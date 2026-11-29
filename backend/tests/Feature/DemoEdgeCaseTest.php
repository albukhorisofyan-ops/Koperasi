<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DemoEdgeCaseTest extends TestCase
{
    /**
     * @var array<int, string>
     */
    private const DEMO_NAMES = [
        '[DEMO] Barang 1',
        '[DEMO] Barang 2',
        '[DEMO] Barang 3',
        '[DEMO] Barang 4',
        '[DEMO] Barang 5',
    ];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Demo edge case membutuhkan MySQL/MariaDB.');
        }

        $this->user = User::create([
            'name'     => 'Admin Demo Test',
            'email'    => 'admin-demo-' . uniqid() . '@koperasi.test',
            'password' => Hash::make('password'),
        ]);

        $this->cleanupDemoData();
    }

    protected function tearDown(): void
    {
        $this->cleanupDemoData();

        parent::tearDown();
    }

    /**
     * Demo harus rollback total dan bisa diulang dengan hasil yang sama.
     */
    public function test_demo_edge_case_rolls_back_and_can_be_repeated(): void
    {
        Sanctum::actingAs($this->user);

        $first = $this->postJson('/api/demo/edge-case');

        $first->assertStatus(200)
            ->assertJsonPath('data.rollback.success', true)
            ->assertJsonPath('data.rollback.transactions_created', 0)
            ->assertJsonPath('data.failure.position', 4)
            ->assertJsonPath('data.failure.http_status', 409)
            ->assertJsonPath('data.online_purchase.stock_before', 10)
            ->assertJsonPath('data.online_purchase.stock_after', 0);

        $items = $first->json('data.items');
        $this->assertCount(5, $items);

        foreach ($items as $item) {
            if ($item['position'] === 4) {
                $this->assertSame(0, $item['final_stock']);
                $this->assertFalse($item['restored']);

                continue;
            }

            $this->assertSame(10, $item['initial_stock']);
            $this->assertSame(10, $item['final_stock']);
            $this->assertTrue($item['restored']);
        }

        // Jalankan ulang untuk membuktikan demo repeatable.
        $second = $this->postJson('/api/demo/edge-case');

        $second->assertStatus(200)
            ->assertJsonPath('data.rollback.success', true)
            ->assertJsonPath('data.failure.position', 4)
            ->assertJsonPath('data.online_purchase.stock_before', 10)
            ->assertJsonPath('data.online_purchase.stock_after', 0);
    }

    /**
     * Perintah artisan harus melaporkan rollback berhasil.
     */
    public function test_demo_command_reports_rollback_success(): void
    {
        $this->artisan('demo:edge-case')
            ->expectsOutputToContain('Rollback berhasil')
            ->assertExitCode(0);
    }

    private function cleanupDemoData(): void
    {
        $productIds = Product::whereIn('name', self::DEMO_NAMES)->pluck('id');

        if ($productIds->isEmpty()) {
            return;
        }

        $transactionIds = TransactionItem::whereIn('product_id', $productIds)
            ->pluck('transaction_id')
            ->unique();

        TransactionItem::whereIn('product_id', $productIds)->delete();
        Transaction::whereIn('id', $transactionIds)->delete();
        Product::whereIn('id', $productIds)->delete();
    }
}
