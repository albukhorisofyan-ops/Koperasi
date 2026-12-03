<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderModelTest extends TestCase
{
    use DatabaseTransactions;

    public function test_orders_and_order_items_tables_have_expected_columns(): void
    {
        $this->assertTrue(Schema::hasTable('orders'));
        $this->assertTrue(Schema::hasColumns('orders', [
            'id',
            'code',
            'customer_name',
            'customer_phone',
            'status',
            'total',
            'transaction_id',
            'created_at',
            'updated_at',
        ]));

        $this->assertTrue(Schema::hasTable('order_items'));
        $this->assertTrue(Schema::hasColumns('order_items', [
            'id',
            'order_id',
            'product_id',
            'quantity',
            'price_at_order',
            'subtotal',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_order_order_item_product_and_transaction_relations(): void
    {
        $product = Product::create([
            'name' => 'Buku Catatan T29',
            'price' => 5000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $transaction = Transaction::create([
            'total' => 10000,
        ]);

        $order = Order::create([
            'code' => 'ORD-T29-' . uniqid(),
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'status' => Order::STATUS_MENUNGGU,
            'total' => 10000,
            'transaction_id' => $transaction->id,
        ]);

        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'price_at_order' => 5000,
            'subtotal' => 10000,
        ]);

        $order->refresh();
        $orderItem->refresh();

        $this->assertCount(1, $order->items);
        $this->assertSame($orderItem->id, $order->items->first()->id);
        $this->assertSame($order->id, $orderItem->order->id);

        $this->assertSame($product->id, $orderItem->product->id);
        $this->assertCount(1, $product->orderItems);
        $this->assertSame($orderItem->id, $product->orderItems->first()->id);

        $this->assertSame($transaction->id, $order->transaction->id);
        $this->assertSame($order->id, $transaction->order->id);
    }

    public function test_order_defaults_to_menunggu_and_restricts_product_deletion(): void
    {
        $product = Product::create([
            'name' => 'Pulpen T29',
            'price' => 3000,
            'stock' => 5,
            'is_active' => true,
        ]);

        $order = Order::create([
            'code' => 'ORD-DEF-' . uniqid(),
            'customer_name' => 'Siti Aminah',
            'customer_phone' => '081298765432',
            'total' => 3000,
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'price_at_order' => 3000,
            'subtotal' => 3000,
        ]);

        $this->assertSame(Order::STATUS_MENUNGGU, $order->fresh()->status);

        $this->expectException(QueryException::class);
        $product->delete();
    }
}
