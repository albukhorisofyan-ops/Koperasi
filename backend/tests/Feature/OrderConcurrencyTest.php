<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\OrderService;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class OrderConcurrencyTest extends TestCase
{
    /**
     * Dua pesanan bersamaan untuk stok terakhir (stok = 1):
     * hanya satu berhasil, satu ditolak, stok akhir 0 (tidak pernah negatif).
     */
    public function test_two_concurrent_orders_for_last_stock_only_one_succeeds(): void
    {
        $product = Product::create([
            'name' => 'Barang Rebutan Order T30',
            'price' => 10000,
            'stock' => 1,
            'is_active' => true,
        ]);

        try {
            $phpBinary = PHP_BINARY;
            $workerScript = base_path('concurrency_worker.php');

            $process1 = new Process([$phpBinary, $workerScript, 'order', (string) $product->id, '1']);
            $process2 = new Process([$phpBinary, $workerScript, 'order', (string) $product->id, '1']);

            $process1->start();
            $process2->start();

            $process1->wait();
            $process2->wait();

            $output1 = json_decode($process1->getOutput(), true);
            $output2 = json_decode($process2->getOutput(), true);

            $statuses = [$output1['status'] ?? 'unknown', $output2['status'] ?? 'unknown'];

            $this->assertContains('success', $statuses, 'Harus ada 1 pesanan yang berhasil');
            $this->assertContains('error', $statuses, 'Harus ada 1 pesanan yang ditolak karena konflik');

            $failedOutput = ($output1['status'] === 'error') ? $output1 : $output2;
            $this->assertEquals(409, $failedOutput['code']);
            $this->assertStringContainsString("Stok {$product->name} tidak cukup", $failedOutput['message']);

            $product->refresh();
            $this->assertEquals(0, $product->stock);
            $this->assertGreaterThanOrEqual(0, $product->stock);
        } finally {
            Order::whereHas('items', function ($query) use ($product) {
                $query->where('product_id', $product->id);
            })->delete();
            $product->delete();
        }
    }

    /**
     * Pesanan online bersamaan dengan checkout kasir memperebutkan stok terakhir (stok = 1):
     * hanya satu berhasil, satu ditolak, stok akhir 0.
     */
    public function test_concurrent_order_and_cashier_checkout_for_last_stock(): void
    {
        $product = Product::create([
            'name' => 'Barang Rebutan Kasir vs Order T30',
            'price' => 12000,
            'stock' => 1,
            'is_active' => true,
        ]);

        try {
            $phpBinary = PHP_BINARY;
            $workerScript = base_path('concurrency_worker.php');

            $processOrder = new Process([$phpBinary, $workerScript, 'order', (string) $product->id, '1']);
            $processCheckout = new Process([$phpBinary, $workerScript, 'checkout', (string) $product->id, '1']);

            $processOrder->start();
            $processCheckout->start();

            $processOrder->wait();
            $processCheckout->wait();

            $outputOrder = json_decode($processOrder->getOutput(), true);
            $outputCheckout = json_decode($processCheckout->getOutput(), true);

            $statuses = [$outputOrder['status'] ?? 'unknown', $outputCheckout['status'] ?? 'unknown'];

            $this->assertContains('success', $statuses, 'Harus ada 1 yang berhasil');
            $this->assertContains('error', $statuses, 'Harus ada 1 yang ditolak karena konflik');

            $failedOutput = ($outputOrder['status'] === 'error') ? $outputOrder : $outputCheckout;
            $this->assertEquals(409, $failedOutput['code']);
            $this->assertStringContainsString("Stok {$product->name} tidak cukup", $failedOutput['message']);

            $product->refresh();
            $this->assertEquals(0, $product->stock);
            $this->assertGreaterThanOrEqual(0, $product->stock);
        } finally {
            Order::whereHas('items', function ($query) use ($product) {
                $query->where('product_id', $product->id);
            })->delete();
            Transaction::whereHas('items', function ($query) use ($product) {
                $query->where('product_id', $product->id);
            })->delete();
            $product->delete();
        }
    }

    /**
     * Pembatalan pesanan bersamaan (batal dua kali secara paralel):
     * tepat satu berhasil, satu ditolak (409), stok hanya kembali satu kali.
     */
    public function test_two_concurrent_cancellations_restore_stock_only_once(): void
    {
        $product = Product::create([
            'name' => 'Barang Batal Konkuren T31',
            'price' => 5000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $order = app(OrderService::class)->createOrder([
            'customer_name' => 'Pemesan Batal Konkuren',
            'customer_phone' => '081234567890',
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
        ]);

        $this->assertEquals(2, $product->fresh()->stock);

        try {
            $phpBinary = PHP_BINARY;
            $workerScript = base_path('concurrency_worker.php');

            $process1 = new Process([$phpBinary, $workerScript, 'cancel-order', (string) $order->id]);
            $process2 = new Process([$phpBinary, $workerScript, 'cancel-order', (string) $order->id]);

            $process1->start();
            $process2->start();

            $process1->wait();
            $process2->wait();

            $output1 = json_decode($process1->getOutput(), true);
            $output2 = json_decode($process2->getOutput(), true);

            $statuses = [$output1['status'] ?? 'unknown', $output2['status'] ?? 'unknown'];

            $this->assertContains('success', $statuses, 'Harus ada 1 pembatalan yang berhasil');
            $this->assertContains('error', $statuses, 'Pembatalan kedua harus ditolak');

            $failedOutput = ($output1['status'] === 'error') ? $output1 : $output2;
            $this->assertEquals(409, $failedOutput['code']);

            // Stok harus tepat 5 (kembali sekali saja, bukan 8)
            $this->assertEquals(5, $product->fresh()->stock);
            $this->assertSame(Order::STATUS_DIBATALKAN, $order->fresh()->status);
        } finally {
            $order->delete();
            $product->delete();
        }
    }

    /**
     * Tandai diambil dan batalkan secara paralel pada pesanan yang sama:
     * hanya satu proses yang boleh berhasil, status dan stok konsisten.
     */
    public function test_concurrent_pickup_and_cancel_only_one_succeeds(): void
    {
        $product = Product::create([
            'name' => 'Barang Pickup vs Batal T31',
            'price' => 6000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $order = app(OrderService::class)->createOrder([
            'customer_name' => 'Pemesan Konflik Aksi',
            'customer_phone' => '081234567890',
            'items' => [['product_id' => $product->id, 'quantity' => 3]],
        ]);

        $this->assertEquals(2, $product->fresh()->stock);

        try {
            $phpBinary = PHP_BINARY;
            $workerScript = base_path('concurrency_worker.php');

            $processPickup = new Process([$phpBinary, $workerScript, 'pickup-order', (string) $order->id]);
            $processCancel = new Process([$phpBinary, $workerScript, 'cancel-order', (string) $order->id]);

            $processPickup->start();
            $processCancel->start();

            $processPickup->wait();
            $processCancel->wait();

            $outputPickup = json_decode($processPickup->getOutput(), true);
            $outputCancel = json_decode($processCancel->getOutput(), true);

            $statuses = [$outputPickup['status'] ?? 'unknown', $outputCancel['status'] ?? 'unknown'];

            $this->assertContains('success', $statuses);
            $this->assertContains('error', $statuses);

            $order->refresh();
            $product->refresh();

            if ($outputPickup['status'] === 'success') {
                $this->assertSame(Order::STATUS_DIAMBIL, $order->status);
                $this->assertNotNull($order->transaction_id);
                $this->assertEquals(2, $product->stock);
            } else {
                $this->assertSame(Order::STATUS_DIBATALKAN, $order->status);
                $this->assertNull($order->transaction_id);
                $this->assertEquals(5, $product->stock);
            }
        } finally {
            $transactionId = $order->fresh()?->transaction_id;
            $order->delete();
            if ($transactionId) {
                Transaction::where('id', $transactionId)->delete();
            }
            $product->delete();
        }
    }
}
