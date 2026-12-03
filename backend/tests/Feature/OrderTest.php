<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        // Beri IP unik per test method agar throttle:10,1 tetap aktif tanpa bocor antar test
        $this->withServerVariables([
            'REMOTE_ADDR' => '10.' . random_int(1, 250) . '.' . random_int(1, 250) . '.' . random_int(1, 250),
        ]);
    }

    public function test_public_can_create_order_reduces_stock_and_updates_dipesan_in_catalog(): void
    {
        $productA = Product::create([
            'name' => 'Buku Tulis T30',
            'price' => 5000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $productB = Product::create([
            'name' => 'Pulpen T30',
            'price' => 3000,
            'stock' => 8,
            'is_active' => true,
        ]);

        // Pesanan lama yang sudah diambil/dibatalkan tidak boleh masuk hitungan 'dipesan'
        $pickedUpOrder = Order::create([
            'code' => 'PO-OLD001',
            'customer_name' => 'Pelanggan Lama',
            'customer_phone' => '081111111111',
            'status' => Order::STATUS_DIAMBIL,
            'total' => 5000,
        ]);
        OrderItem::create([
            'order_id' => $pickedUpOrder->id,
            'product_id' => $productA->id,
            'quantity' => 1,
            'price_at_order' => 5000,
            'subtotal' => 5000,
        ]);

        $cancelledOrder = Order::create([
            'code' => 'PO-OLD002',
            'customer_name' => 'Pelanggan Batal',
            'customer_phone' => '081111111112',
            'status' => Order::STATUS_DIBATALKAN,
            'total' => 5000,
        ]);
        OrderItem::create([
            'order_id' => $cancelledOrder->id,
            'product_id' => $productA->id,
            'quantity' => 2,
            'price_at_order' => 5000,
            'subtotal' => 10000,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 2],
                ['product_id' => $productB->id, 'quantity' => 3],
            ],
        ]);

        $response->assertStatus(201);
        $response->assertJson(['message' => 'Pesanan berhasil dibuat']);

        $code = $response->json('data.code');
        $this->assertMatchesRegularExpression('/^PO-[A-Z0-9]{6}$/', $code);
        $this->assertSame(Order::STATUS_MENUNGGU, $response->json('data.status'));

        $expectedTotal = (5000 * 2) + (3000 * 3); // 19000
        $this->assertEquals($expectedTotal, $response->json('data.total'));

        // Stok berkurang langsung saat pesanan dibuat
        $this->assertEquals(8, $productA->fresh()->stock);
        $this->assertEquals(5, $productB->fresh()->stock);

        $orderId = $response->json('data.id');
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'code' => $code,
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'status' => Order::STATUS_MENUNGGU,
            'total' => $expectedTotal,
        ]);

        $this->assertDatabaseHas('order_items', [
            'order_id' => $orderId,
            'product_id' => $productA->id,
            'quantity' => 2,
            'price_at_order' => 5000,
            'subtotal' => 10000,
        ]);

        // Katalog publik (tanpa login) harus menampilkan field 'dipesan' (hanya status menunggu)
        $catalogResponse = $this->getJson('/api/products');
        $catalogResponse->assertStatus(200);
        $catalogResponse->assertJsonFragment([
            'id' => $productA->id,
            'stock' => 8,
            'dipesan' => 2,
        ]);
        $catalogResponse->assertJsonFragment([
            'id' => $productB->id,
            'stock' => 5,
            'dipesan' => 3,
        ]);
    }

    public function test_create_order_ignores_client_provided_price_and_total(): void
    {
        $product = Product::create([
            'name' => 'Kopi Spesial T30',
            'price' => 15000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Ani',
            'customer_phone' => '081234567890',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'price' => 100,
                    'subtotal' => 200,
                ],
            ],
            'total' => 200,
        ]);

        $response->assertStatus(201);
        $this->assertEquals(30000, $response->json('data.total'));
        $this->assertEquals(30000, Order::find($response->json('data.id'))->total);
    }

    public function test_create_order_rolls_back_completely_when_one_item_has_insufficient_stock(): void
    {
        $productA = Product::create([
            'name' => 'Produk Cukup T30',
            'price' => 4000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $productB = Product::create([
            'name' => 'Produk Habis T30',
            'price' => 8000,
            'stock' => 1,
            'is_active' => true,
        ]);

        $ordersBefore = Order::count();
        $itemsBefore = OrderItem::count();

        $response = $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 2],
                ['product_id' => $productB->id, 'quantity' => 2],
            ],
        ]);

        $response->assertStatus(409);
        $response->assertJson([
            'message' => "Stok {$productB->name} tidak cukup",
        ]);

        $this->assertEquals(10, $productA->fresh()->stock);
        $this->assertEquals(1, $productB->fresh()->stock);
        $this->assertEquals($ordersBefore, Order::count());
        $this->assertEquals($itemsBefore, OrderItem::count());
    }

    public function test_create_order_fails_when_product_not_found_or_inactive(): void
    {
        $active = Product::create([
            'name' => 'Produk Aktif T30',
            'price' => 2000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $inactive = Product::create([
            'name' => 'Produk Nonaktif T30',
            'price' => 5000,
            'stock' => 10,
            'is_active' => false,
        ]);

        $ordersBefore = Order::count();

        // Barang tidak ditemukan -> 404 & rollback
        $resNotFound = $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'items' => [
                ['product_id' => $active->id, 'quantity' => 2],
                ['product_id' => 999999, 'quantity' => 1],
            ],
        ]);
        $resNotFound->assertStatus(404);
        $resNotFound->assertJson(['message' => 'Barang tidak ditemukan']);
        $this->assertEquals(10, $active->fresh()->stock);

        // Barang nonaktif -> 409 & rollback
        $resInactive = $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'items' => [
                ['product_id' => $active->id, 'quantity' => 2],
                ['product_id' => $inactive->id, 'quantity' => 1],
            ],
        ]);
        $resInactive->assertStatus(409);
        $resInactive->assertJson(['message' => "Barang {$inactive->name} tidak tersedia"]);
        $this->assertEquals(10, $active->fresh()->stock);
        $this->assertEquals($ordersBefore, Order::count());
    }

    public function test_create_order_validates_input_according_to_requirements(): void
    {
        $products = [];
        for ($i = 1; $i <= 6; $i++) {
            $products[] = Product::create([
                'name' => "Barang Validasi {$i}",
                'price' => 1000,
                'stock' => 20,
                'is_active' => true,
            ]);
        }

        // Nama kosong & WA kosong & items kosong
        $this->postJson('/api/orders', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['customer_name', 'customer_phone', 'items']);

        // Nomor WA bukan angka / kurang dari 10 digit / lebih dari 15 digit
        foreach (['0812-3456-789', '081234567', '0812345678901234', 'abc1234567890'] as $index => $badPhone) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.' . ($index + 10)])
                ->postJson('/api/orders', [
                    'customer_name' => 'Budi',
                    'customer_phone' => $badPhone,
                    'items' => [['product_id' => $products[0]->id, 'quantity' => 1]],
                ])->assertStatus(422)->assertJsonValidationErrors(['customer_phone']);
        }

        // Lebih dari 5 jenis barang (6 barang)
        $sixItems = array_map(fn ($p) => ['product_id' => $p->id, 'quantity' => 1], $products);
        $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'items' => $sixItems,
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);

        // Jumlah 0 atau > 10 pcs
        $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'items' => [['product_id' => $products[0]->id, 'quantity' => 0]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.quantity']);

        $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'items' => [['product_id' => $products[0]->id, 'quantity' => 11]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.quantity']);

        // Duplikat product_id yang jumlah totalnya > 10 pcs
        $this->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'customer_phone' => '081234567890',
            'items' => [
                ['product_id' => $products[0]->id, 'quantity' => 6],
                ['product_id' => $products[0]->id, 'quantity' => 5],
            ],
        ])->assertStatus(422)->assertJsonValidationErrors(['items']);
    }

    public function test_public_can_check_order_by_code_with_masked_whatsapp_number(): void
    {
        $product = Product::create([
            'name' => 'Penghapus T30',
            'price' => 2500,
            'stock' => 10,
            'is_active' => true,
        ]);

        $rawPhone = '081234567890';

        $createRes = $this->postJson('/api/orders', [
            'customer_name' => 'Rina Kartika',
            'customer_phone' => $rawPhone,
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ]);
        $createRes->assertStatus(201);
        $code = $createRes->json('data.code');

        $showRes = $this->getJson("/api/orders/{$code}");
        $showRes->assertStatus(200);
        $showRes->assertJsonPath('data.code', $code);
        $showRes->assertJsonPath('data.customer_name', 'Rina Kartika');
        $showRes->assertJsonPath('data.status', Order::STATUS_MENUNGGU);
        $showRes->assertJsonPath('data.total', 5000);
        $showRes->assertJsonPath('data.customer_phone', '0812*****890');
        $showRes->assertJsonCount(1, 'data.items');

        // Nomor WA asli tidak boleh terekspos di GET /api/orders/{code}
        $this->assertStringNotContainsString($rawPhone, json_encode($showRes->json()));

        // Kode tidak ditemukan -> 404
        $this->getJson('/api/orders/PO-XXXXXX')
            ->assertStatus(404)
            ->assertJson(['message' => 'Pesanan tidak ditemukan']);
    }

    public function test_create_order_endpoint_is_rate_limited_to_10_per_minute(): void
    {
        $uniqueIp = '198.51.100.' . random_int(1, 250);

        for ($i = 0; $i < 10; $i++) {
            $res = $this->withServerVariables(['REMOTE_ADDR' => $uniqueIp])
                ->postJson('/api/orders', []);
            $this->assertNotEquals(429, $res->status());
        }

        $throttledRes = $this->withServerVariables(['REMOTE_ADDR' => $uniqueIp])
            ->postJson('/api/orders', []);
        $throttledRes->assertStatus(429);
    }
}
