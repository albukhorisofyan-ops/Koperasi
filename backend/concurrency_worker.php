<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Exceptions\CheckoutException;
use App\Exceptions\OrderException;
use App\Services\CheckoutService;
use App\Services\OrderService;
use App\Services\ProductService;

$action = $argv[1] ?? 'checkout'; // 'checkout', 'simulate', 'restock', 'order', 'cancel-order', 'pickup-order'
$targetId = (int) ($argv[2] ?? 0);
$quantity = (int) ($argv[3] ?? 1);

$checkoutService = app(CheckoutService::class);
$orderService = app(OrderService::class);
$productService = app(ProductService::class);

try {
    if ($action === 'simulate') {
        $product = $checkoutService->simulateOnlinePurchase($targetId, $quantity);
        echo json_encode([
            'status' => 'success',
            'type' => 'simulate',
            'product_id' => $product->id,
            'stock' => $product->stock,
        ]);
    } elseif ($action === 'order') {
        $order = $orderService->createOrder([
            'customer_name' => 'Pembeli Konkuren',
            'customer_phone' => '081234567890',
            'items' => [
                ['product_id' => $targetId, 'quantity' => $quantity],
            ],
        ]);
        echo json_encode([
            'status' => 'success',
            'type' => 'order',
            'order_id' => $order->id,
            'code' => $order->code,
            'total' => $order->total,
        ]);
    } elseif ($action === 'cancel-order') {
        $order = $orderService->cancelOrder($targetId);
        echo json_encode([
            'status' => 'success',
            'type' => 'cancel-order',
            'order_id' => $order->id,
            'order_status' => $order->status,
        ]);
    } elseif ($action === 'pickup-order') {
        $order = $orderService->markAsPickedUp($targetId);
        echo json_encode([
            'status' => 'success',
            'type' => 'pickup-order',
            'order_id' => $order->id,
            'order_status' => $order->status,
            'transaction_id' => $order->transaction_id,
        ]);
    } elseif ($action === 'restock') {
        $product = $productService->restockProduct($targetId, $quantity);
        if (!$product) {
            echo json_encode([
                'status' => 'error',
                'code' => 404,
                'message' => 'Barang tidak ditemukan',
            ]);
        } else {
            echo json_encode([
                'status' => 'success',
                'type' => 'restock',
                'product_id' => $product->id,
                'stock' => $product->stock,
            ]);
        }
    } else {
        $transaction = $checkoutService->checkout([
            ['product_id' => $targetId, 'quantity' => $quantity],
        ]);
        echo json_encode([
            'status' => 'success',
            'type' => 'checkout',
            'transaction_id' => $transaction->id,
            'total' => $transaction->total,
        ]);
    }
} catch (CheckoutException|OrderException $e) {
    echo json_encode([
        'status' => 'error',
        'code' => $e->getStatusCode(),
        'message' => $e->getMessage(),
    ]);
} catch (\Throwable $e) {
    echo json_encode([
        'status' => 'error',
        'code' => 500,
        'message' => $e->getMessage(),
    ]);
}
