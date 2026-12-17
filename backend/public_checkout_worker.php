<?php

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$productId = (int) ($argv[1] ?? 0);
$quantity = (int) ($argv[2] ?? 1);

config(['koperasi.public_checkout' => true]);

$httpKernel = $app->make(HttpKernel::class);

$request = Request::create(
    '/api/public/checkout',
    'POST',
    [],
    [],
    [],
    [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
    ],
    json_encode([
        'items' => [
            ['product_id' => $productId, 'quantity' => $quantity],
        ],
    ])
);

try {
    $response = $httpKernel->handle($request);
    $body = json_decode($response->getContent(), true);
    $statusCode = $response->getStatusCode();

    echo json_encode([
        'status' => $statusCode === 201 ? 'success' : 'error',
        'code' => $statusCode,
        'message' => $body['message'] ?? null,
        'transaction_id' => $body['data']['id'] ?? null,
        'total' => $body['data']['total'] ?? null,
    ]);

    $httpKernel->terminate($request, $response);
} catch (\Throwable $e) {
    echo json_encode([
        'status' => 'error',
        'code' => 500,
        'message' => $e->getMessage(),
    ]);
}
