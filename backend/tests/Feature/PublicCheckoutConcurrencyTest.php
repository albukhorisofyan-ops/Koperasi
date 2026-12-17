<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PublicCheckoutConcurrencyTest extends TestCase
{
    /**
     * Uji dua pembelian publik bersamaan untuk stok terakhir (sisa 1).
     * Selesai jika: hanya satu berhasil, stok tidak pernah negatif.
     */
    public function test_concurrent_public_checkouts_for_last_stock_only_one_succeeds(): void
    {
        $product = Product::create([
            'name' => 'Barang Stok Rebutan Publik',
            'price' => 10000,
            'stock' => 1,
            'is_active' => true,
        ]);

        try {
            $phpBinary = PHP_BINARY;
            $workerScript = base_path('public_checkout_worker.php');

            $process1 = new Process([$phpBinary, $workerScript, (string) $product->id, '1']);
            $process2 = new Process([$phpBinary, $workerScript, (string) $product->id, '1']);

            $process1->start();
            $process2->start();

            $process1->wait();
            $process2->wait();

            $output1 = json_decode(trim($process1->getOutput()), true);
            $output2 = json_decode(trim($process2->getOutput()), true);

            $this->assertIsArray($output1, 'Output proses 1 tidak valid: ' . $process1->getOutput() . $process1->getErrorOutput());
            $this->assertIsArray($output2, 'Output proses 2 tidak valid: ' . $process2->getOutput() . $process2->getErrorOutput());

            $statuses = [$output1['status'] ?? 'unknown', $output2['status'] ?? 'unknown'];

            $this->assertContains('success', $statuses, 'Harus ada 1 pembelian publik yang berhasil');
            $this->assertContains('error', $statuses, 'Harus ada 1 pembelian publik yang ditolak karena konflik');

            $failedOutput = ($output1['status'] === 'error') ? $output1 : $output2;
            $this->assertEquals(409, $failedOutput['code']);
            $this->assertEquals("Stok {$product->name} tidak cukup", $failedOutput['message']);

            $product->refresh();
            $this->assertEquals(0, $product->stock);
            $this->assertGreaterThanOrEqual(0, $product->stock);

            $transactions = Transaction::whereHas('items', function ($query) use ($product) {
                $query->where('product_id', $product->id);
            })->get();
            $this->assertCount(1, $transactions);
        } finally {
            Transaction::whereHas('items', function ($query) use ($product) {
                $query->where('product_id', $product->id);
            })->delete();
            $product->delete();
        }
    }
}
