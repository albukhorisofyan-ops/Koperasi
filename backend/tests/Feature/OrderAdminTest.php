<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrderAdminTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Pesanan Test',
            'email' => 'admin-order-' . uniqid() . '@koperasi.test',
            'password' => Hash::make('password'),
        ]);

        $this->withServerVariables([
            'REMOTE_ADDR' => '10.' . random_int(1, 250) . '.' . random_int(1, 250) . '.' . random_int(1, 250),
        ]);
    }

    public function test_guest_receives_401_on_admin_order_endpoints(): void
    {
        $this->getJson('/api/orders')->assertStatus(401);
        $this->patchJson('/api/orders/1/pickup')->assertStatus(401);
        $this->patchJson('/api/orders/1/cancel')->assertStatus(401);
    }

    public function test_admin_can_list_orders_and_filter_by_status(): void
    {
        $product = Product::create([
            'name' => 'Buku Daftar T31',
            'price' => 4000,
            'stock' => 20,
            'is_active' => true,
        ]);

        $res1 = $this->postJson('/api/orders', [
            'customer_name' => 'Pelanggan Menunggu',
            'customer_phone' => '081234567890',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);
        $res1->assertStatus(201);
        $order1Id = $res1->json('data.id');

        $res2 = $this->postJson('/api/orders', [
            'customer_name' => 'Pelanggan Batal',
            'customer_phone' => '081234567891',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ]);
        $res2->assertStatus(201);
        $order2Id = $res2->json('data.id');

        Sanctum::actingAs($this->admin);

        $this->patchJson("/api/orders/{$order2Id}/cancel")->assertStatus(200);

        $allRes = $this->getJson('/api/orders');
        $allRes->assertStatus(200);
        $allRes->assertJsonFragment(['id' => $order1Id, 'customer_phone' => '081234567890']);
        $allRes->assertJsonFragment(['id' => $order2Id, 'status' => Order::STATUS_DIBATALKAN]);

        $waitingRes = $this->getJson('/api/orders?status=menunggu');
        $waitingRes->assertStatus(200);
        $waitingRes->assertJsonFragment(['id' => $order1Id]);
        $waitingRes->assertJsonMissing(['id' => $order2Id]);
    }

    public function test_pickup_creates_transaction_without_reducing_stock_again_and_prevents_double_pickup(): void
    {
        $productA = Product::create([
            'name' => 'Air Mineral T31',
            'price' => 3000,
            'stock' => 10,
            'is_active' => true,
        ]);
        $productB = Product::create([
            'name' => 'Roti T31',
            'price' => 7000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $orderRes = $this->postJson('/api/orders', [
            'customer_name' => 'Andi Wijaya',
            'customer_phone' => '081234567890',
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 2],
                ['product_id' => $productB->id, 'quantity' => 1],
            ],
        ]);
        $orderRes->assertStatus(201);
        $orderId = $orderRes->json('data.id');

        // Stok sudah berkurang saat pesanan dibuat: A=8, B=4
        $this->assertEquals(8, $productA->fresh()->stock);
        $this->assertEquals(4, $productB->fresh()->stock);

        $trxCountBefore = Transaction::count();

        Sanctum::actingAs($this->admin);

        // Tandai diambil
        $pickupRes = $this->patchJson("/api/orders/{$orderId}/pickup");
        $pickupRes->assertStatus(200);
        $pickupRes->assertJsonPath('data.status', Order::STATUS_DIAMBIL);

        $transactionId = $pickupRes->json('data.transaction_id');
        $this->assertNotNull($transactionId);
        $this->assertEquals($trxCountBefore + 1, Transaction::count());

        // Stok TIDAK berkurang lagi
        $this->assertEquals(8, $productA->fresh()->stock);
        $this->assertEquals(4, $productB->fresh()->stock);

        // Transaksi dan detail item tercatat dengan benar (termasuk harga saat memesan)
        $this->assertDatabaseHas('transactions', [
            'id' => $transactionId,
            'total' => 13000, // (3000 * 2) + (7000 * 1)
        ]);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transactionId,
            'product_id' => $productA->id,
            'quantity' => 2,
            'price_at_purchase' => 3000,
            'subtotal' => 6000,
        ]);

        // Field 'dipesan' di katalog kembali menjadi 0
        $this->getJson('/api/products')
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $productA->id, 'dipesan' => 0])
            ->assertJsonFragment(['id' => $productB->id, 'dipesan' => 0]);

        // Tandai diambil dua kali -> harus ditolak 409, tidak membuat transaksi baru
        $this->patchJson("/api/orders/{$orderId}/pickup")
            ->assertStatus(409);
        $this->assertEquals($trxCountBefore + 1, Transaction::count());

        // Batalkan pesanan yang sudah diambil -> harus ditolak 409, stok tetap
        $this->patchJson("/api/orders/{$orderId}/cancel")
            ->assertStatus(409);
        $this->assertEquals(8, $productA->fresh()->stock);
        $this->assertEquals(4, $productB->fresh()->stock);
    }

    public function test_cancel_restores_stock_exactly_once_and_prevents_double_cancel(): void
    {
        $productA = Product::create([
            'name' => 'Pulpen Batal T31',
            'price' => 2500,
            'stock' => 10,
            'is_active' => true,
        ]);
        $productB = Product::create([
            'name' => 'Penghapus Batal T31',
            'price' => 1500,
            'stock' => 6,
            'is_active' => true,
        ]);

        $orderRes = $this->postJson('/api/orders', [
            'customer_name' => 'Dewi Lestari',
            'customer_phone' => '081234567899',
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 4],
                ['product_id' => $productB->id, 'quantity' => 2],
            ],
        ]);
        $orderRes->assertStatus(201);
        $orderId = $orderRes->json('data.id');

        $this->assertEquals(6, $productA->fresh()->stock);
        $this->assertEquals(4, $productB->fresh()->stock);

        $trxCountBefore = Transaction::count();

        Sanctum::actingAs($this->admin);

        // Batalkan pertama kali: stok kembali ke awal
        $cancelRes = $this->patchJson("/api/orders/{$orderId}/cancel");
        $cancelRes->assertStatus(200);
        $cancelRes->assertJsonPath('data.status', Order::STATUS_DIBATALKAN);

        $this->assertEquals(10, $productA->fresh()->stock);
        $this->assertEquals(6, $productB->fresh()->stock);
        $this->assertEquals($trxCountBefore, Transaction::count());

        // Field 'dipesan' kembali 0
        $this->getJson('/api/products')
            ->assertStatus(200)
            ->assertJsonFragment(['id' => $productA->id, 'dipesan' => 0]);

        // Batalkan kedua kali: harus ditolak 409 dan stok TIDAK bertambah dua kali
        $this->patchJson("/api/orders/{$orderId}/cancel")
            ->assertStatus(409);

        $this->assertEquals(10, $productA->fresh()->stock);
        $this->assertEquals(6, $productB->fresh()->stock);

        // Tandai diambil setelah dibatalkan: harus ditolak 409
        $this->patchJson("/api/orders/{$orderId}/pickup")
            ->assertStatus(409);
        $this->assertEquals($trxCountBefore, Transaction::count());
    }

    public function test_pickup_and_cancel_return_404_when_order_not_found(): void
    {
        Sanctum::actingAs($this->admin);

        $this->patchJson('/api/orders/999999/pickup')
            ->assertStatus(404)
            ->assertJson(['message' => 'Pesanan tidak ditemukan']);

        $this->patchJson('/api/orders/999999/cancel')
            ->assertStatus(404)
            ->assertJson(['message' => 'Pesanan tidak ditemukan']);
    }
}
