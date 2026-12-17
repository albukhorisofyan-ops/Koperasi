<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PublicCheckoutTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        config(['koperasi.public_checkout' => true]);
    }

    private function createProduct(string $name, int $price, int $stock, bool $isActive = true): Product
    {
        return Product::create([
            'name' => $name,
            'price' => $price,
            'stock' => $stock,
            'is_active' => $isActive,
        ]);
    }

    public function test_public_checkout_success_reduces_stock_and_records_transaction(): void
    {
        $productA = $this->createProduct('Buku Publik Uji', 5000, 10);
        $productB = $this->createProduct('Pulpen Publik Uji', 3000, 15);

        $response = $this->postJson('/api/public/checkout', [
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 2],
                ['product_id' => $productB->id, 'quantity' => 3],
            ],
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'message' => 'Checkout berhasil',
            'data' => [
                'total' => 19000,
            ],
        ]);
        $response->assertJsonFragment([
            'name' => $productA->name,
            'quantity' => 2,
            'subtotal' => 10000,
        ]);
        $response->assertJsonFragment([
            'name' => $productB->name,
            'quantity' => 3,
            'subtotal' => 9000,
        ]);

        $transactionId = $response->json('data.id');
        $this->assertNotNull($transactionId);

        $this->assertEquals(8, $productA->fresh()->stock);
        $this->assertEquals(12, $productB->fresh()->stock);

        $this->assertDatabaseHas('transactions', [
            'id' => $transactionId,
            'total' => 19000,
        ]);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transactionId,
            'product_id' => $productA->id,
            'quantity' => 2,
            'subtotal' => 10000,
        ]);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transactionId,
            'product_id' => $productB->id,
            'quantity' => 3,
            'subtotal' => 9000,
        ]);
    }

    public function test_public_checkout_returns_404_and_keeps_stock_when_disabled(): void
    {
        config(['koperasi.public_checkout' => false]);

        $product = $this->createProduct('Barang Nonaktif Publik', 5000, 5);

        $transactionCountBefore = Transaction::count();
        $itemCountBefore = TransactionItem::count();

        $response = $this->postJson('/api/public/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);

        $response->assertStatus(404);
        $this->assertEquals(5, $product->fresh()->stock);
        $this->assertEquals($transactionCountBefore, Transaction::count());
        $this->assertEquals($itemCountBefore, TransactionItem::count());
    }

    public function test_public_checkout_validates_input(): void
    {
        $product = $this->createProduct('Barang Validasi Publik', 5000, 10);

        // Quantity 0
        $response = $this->postJson('/api/public/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 0],
            ],
        ]);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items.0.quantity']);
        $this->assertEquals('Jumlah beli minimal 1.', $response->json('errors')['items.0.quantity'][0]);

        // Quantity 6
        $response = $this->postJson('/api/public/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 6],
            ],
        ]);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items.0.quantity']);
        $this->assertEquals('Jumlah beli maksimal 5.', $response->json('errors')['items.0.quantity'][0]);

        // 6 jenis barang
        $products = [];
        for ($i = 1; $i <= 6; $i++) {
            $products[] = $this->createProduct("Barang Validasi Publik {$i}", 1000, 5);
        }

        $response = $this->postJson('/api/public/checkout', [
            'items' => array_map(fn ($item) => [
                'product_id' => $item->id,
                'quantity' => 1,
            ], $products),
        ]);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items']);
        $this->assertEquals('Keranjang belanja maksimal berisi 5 jenis barang.', $response->json('errors')['items'][0]);

        // product_id ganda
        $response = $this->postJson('/api/public/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ]);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items.0.product_id', 'items.1.product_id']);
        $this->assertEquals('ID barang tidak boleh ganda.', $response->json('errors')['items.0.product_id'][0]);

        $this->assertEquals(10, $product->fresh()->stock);
    }

    public function test_public_checkout_returns_409_and_keeps_stock_when_stock_insufficient(): void
    {
        $product = $this->createProduct('Barang Stok Kurang Publik', 5000, 2);

        $transactionCountBefore = Transaction::count();

        $response = $this->postJson('/api/public/checkout', [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 3],
            ],
        ]);

        $response->assertStatus(409);
        $response->assertJson([
            'message' => "Stok {$product->name} tidak cukup",
        ]);
        $this->assertEquals(2, $product->fresh()->stock);
        $this->assertEquals($transactionCountBefore, Transaction::count());
    }

    public function test_public_checkout_rolls_back_all_items_when_third_item_has_insufficient_stock(): void
    {
        $productA = $this->createProduct('Rollback Publik A', 4000, 5);
        $productB = $this->createProduct('Rollback Publik B', 3000, 5);
        $productC = $this->createProduct('Rollback Publik C', 2000, 1);

        $transactionCountBefore = Transaction::count();
        $itemCountBefore = TransactionItem::count();

        $response = $this->postJson('/api/public/checkout', [
            'items' => [
                ['product_id' => $productA->id, 'quantity' => 2],
                ['product_id' => $productB->id, 'quantity' => 2],
                ['product_id' => $productC->id, 'quantity' => 2],
            ],
        ]);

        $response->assertStatus(409);
        $response->assertJson([
            'message' => "Stok {$productC->name} tidak cukup",
        ]);

        $this->assertEquals(5, $productA->fresh()->stock);
        $this->assertEquals(5, $productB->fresh()->stock);
        $this->assertEquals(1, $productC->fresh()->stock);
        $this->assertEquals($transactionCountBefore, Transaction::count());
        $this->assertEquals($itemCountBefore, TransactionItem::count());
    }

    public function test_guest_still_gets_401_on_cashier_checkout_and_transactions(): void
    {
        $response = $this->postJson('/api/checkout', [
            'items' => [
                ['product_id' => 1, 'quantity' => 1],
            ],
        ]);
        $response->assertStatus(401);

        $response = $this->getJson('/api/transactions');
        $response->assertStatus(401);
    }
}
