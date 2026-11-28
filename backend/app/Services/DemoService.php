<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\Product;
use App\Models\TransactionItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DemoService
{
    public const DEMO_PRODUCT_COUNT = 5;

    public const DEMO_INITIAL_STOCK = 10;

    /**
     * Barang ke-4 (posisi 4) adalah barang yang dibeli pembeli online.
     */
    public const INTERRUPT_AFTER_POSITION = 3;

    public const ONLINE_CONNECTION = 'demo_online';

    public function __construct(
        protected CheckoutService $checkoutService
    ) {}

    /**
     * Jalankan skenario 30%: checkout 5 barang, lalu pembeli online
     * menghabiskan stok barang ke-4 di tengah proses checkout kasir.
     *
     * @return array<string, mixed>
     *
     * @throws CheckoutException
     */
    public function runEdgeCaseDemo(): array
    {
        $this->ensureSupportedDriver();

        $startedAt = microtime(true);
        $timeline = [];

        $products = $this->prepareDemoProducts();
        $sortedProducts = $products->sortBy('id')->values();

        $items = $sortedProducts->map(fn (Product $product) => [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->all();

        $initialStocks = $sortedProducts->mapWithKeys(fn (Product $product) => [
            $product->id => $product->stock,
        ])->all();

        $targetProduct = $sortedProducts->get(self::INTERRUPT_AFTER_POSITION);

        if (! $targetProduct) {
            throw new CheckoutException('Barang demo ke-4 tidak tersedia.', 500);
        }

        // Habiskan seluruh stok barang ke-4 agar checkout kasir pasti gagal.
        $onlineQuantity = $targetProduct->stock;

        $timeline[] = $this->step(
            count($timeline) + 1,
            'setup',
            sprintf(
                'Menyiapkan %d barang demo dengan stok awal %d pcs masing-masing.',
                self::DEMO_PRODUCT_COUNT,
                self::DEMO_INITIAL_STOCK
            )
        );

        $timeline[] = $this->step(
            count($timeline) + 1,
            'checkout_start',
            'Checkout kasir dimulai untuk 5 barang (all-or-nothing).'
        );

        $demoProductIds = $sortedProducts->pluck('id')->all();
        $transactionItemsBefore = TransactionItem::whereIn('product_id', $demoProductIds)->count();

        $onlinePurchase = null;
        $failure = null;
        $unexpectedSuccess = false;
        $lastProcessedPosition = 0;

        try {
            $this->checkoutService->checkout(
                $items,
                function (Product $product, int $position) use (
                    &$onlinePurchase,
                    &$timeline,
                    &$lastProcessedPosition,
                    $targetProduct,
                    $onlineQuantity
                ): void {
                    $lastProcessedPosition = $position;

                    if ($position !== self::INTERRUPT_AFTER_POSITION) {
                        return;
                    }

                    $timeline[] = $this->step(
                        count($timeline) + 1,
                        'items_locked',
                        sprintf(
                            'Barang 1-%d sudah dikunci dan stoknya sementara dikurangi di dalam transaksi kasir.',
                            self::INTERRUPT_AFTER_POSITION
                        )
                    );

                    $onlinePurchase = $this->purchaseOnlineOnSeparateConnection(
                        $targetProduct->id,
                        $onlineQuantity
                    );

                    $timeline[] = $this->step(
                        count($timeline) + 1,
                        'online_purchase',
                        sprintf(
                            'Pembeli online (koneksi database terpisah) membeli %d pcs %s: stok %d -> %d.',
                            $onlinePurchase['quantity'],
                            $onlinePurchase['name'],
                            $onlinePurchase['stock_before'],
                            $onlinePurchase['stock_after']
                        )
                    );
                }
            );

            // Seharusnya tidak pernah sampai di sini karena stok barang ke-4 habis.
            $unexpectedSuccess = true;
        } catch (CheckoutException $e) {
            // Pastikan kegagalan benar-benar terjadi pada barang ke-4 setelah
            // pembelian online, bukan kegagalan setup di barang sebelumnya.
            if ($onlinePurchase === null || $lastProcessedPosition < self::INTERRUPT_AFTER_POSITION) {
                throw $e;
            }

            $failure = [
                'position' => self::INTERRUPT_AFTER_POSITION + 1,
                'product_id' => $targetProduct->id,
                'name' => $targetProduct->name,
                'requested_quantity' => 1,
                'available_stock' => 0,
                'http_status' => $e->getStatusCode(),
                'message' => $e->getMessage(),
            ];
        }

        $transactionItemsAfter = TransactionItem::whereIn('product_id', $demoProductIds)->count();
        $transactionsCreated = $transactionItemsAfter - $transactionItemsBefore;

        // Ambil stok terbaru setelah transaksi kasir selesai/rollback.
        $finalProducts = Product::whereIn('id', $demoProductIds)
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        $itemResults = [];

        foreach ($sortedProducts as $index => $product) {
            $position = $index + 1;
            $isTarget = $position === self::INTERRUPT_AFTER_POSITION + 1;
            $initialStock = $initialStocks[$product->id];
            $finalStock = $finalProducts[$product->id]->stock ?? 0;

            $itemResults[] = [
                'position' => $position,
                'product_id' => $product->id,
                'name' => $product->name,
                'quantity' => 1,
                'initial_stock' => $initialStock,
                'final_stock' => $finalStock,
                'restored' => ! $isTarget && $finalStock === $initialStock,
                'note' => $isTarget
                    ? 'Terjual habis oleh pembeli online (bukan oleh checkout kasir)'
                    : 'Tidak berubah karena transaksi kasir di-rollback',
            ];
        }

        if ($failure) {
            $failure['available_stock'] = $finalProducts[$targetProduct->id]->stock ?? 0;
        }

        $nonTargetRestored = collect($itemResults)
            ->reject(fn (array $item) => $item['position'] === self::INTERRUPT_AFTER_POSITION + 1)
            ->every(fn (array $item) => $item['restored'] === true);

        $rollbackSuccess = ! $unexpectedSuccess
            && $failure !== null
            && $nonTargetRestored
            && $transactionsCreated === 0;

        $timeline[] = $this->step(
            count($timeline) + 1,
            'checkout_failed',
            $failure
                ? sprintf('Checkout kasir gagal pada barang ke-4: "%s".', $failure['message'])
                : 'Checkout kasir tidak gagal seperti yang diharapkan.'
        );

        $timeline[] = $this->step(
            count($timeline) + 1,
            'rollback',
            $rollbackSuccess
                ? 'Transaksi kasir di-rollback. Stok barang 1, 2, 3, dan 5 kembali ke nilai awal.'
                : 'Rollback tidak terverifikasi. Periksa stok dan transaksi yang tersimpan.'
        );

        $timeline[] = $this->step(
            count($timeline) + 1,
            'verification',
            sprintf(
                'Transaksi kasir baru: %d. Stok tidak pernah negatif. Demo dapat diulang.',
                $transactionsCreated
            )
        );

        return [
            'scenario' => 'checkout_5_items_with_online_purchase_interrupt',
            'description' => 'Kasir checkout 5 barang. Saat checkout memproses barang ke-4, pembeli online menghabiskan stok barang tersebut.',
            'initial_stock_per_product' => self::DEMO_INITIAL_STOCK,
            'items' => $itemResults,
            'online_purchase' => $onlinePurchase,
            'failure' => $failure,
            'rollback' => [
                'success' => $rollbackSuccess,
                'non_target_products_restored' => $nonTargetRestored,
                'transactions_created' => $transactionsCreated,
                'message' => $rollbackSuccess
                    ? 'Rollback berhasil: stok barang 1, 2, 3, dan 5 utuh, tidak ada transaksi kasir yang tersimpan.'
                    : 'Rollback gagal diverifikasi. Periksa detail demo.',
            ],
            'timeline' => $timeline,
            'duration_ms' => round((microtime(true) - $startedAt) * 1000, 2),
        ];
    }

    /**
     * Siapkan 5 barang demo dengan stok yang selalu di-reset agar demo repeatable.
     *
     * @return Collection<int, Product>
     */
    private function prepareDemoProducts(): Collection
    {
        for ($index = 1; $index <= self::DEMO_PRODUCT_COUNT; $index++) {
            Product::updateOrCreate(
                ['name' => $this->demoProductName($index)],
                [
                    'price' => 1000 * $index,
                    'stock' => self::DEMO_INITIAL_STOCK,
                    'is_active' => true,
                ]
            );
        }

        return Product::whereIn('name', $this->demoProductNames())
            ->orderBy('id')
            ->get();
    }

    /**
     * Simulasikan pembeli online pada koneksi database terpisah, sehingga
     * pembelian tersebut benar-benar commit di tengah transaksi checkout kasir.
     *
     * @return array{product_id: int, name: string, quantity: int, stock_before: int, stock_after: int, connection: string}
     *
     * @throws CheckoutException
     */
    private function purchaseOnlineOnSeparateConnection(int $productId, int $quantity): array
    {
        $connection = self::ONLINE_CONNECTION;
        $defaultConnection = config('database.default');
        $baseConfig = config("database.connections.{$defaultConnection}");

        if (! is_array($baseConfig)) {
            throw new CheckoutException('Konfigurasi database demo tidak ditemukan.', 500);
        }

        config(["database.connections.{$connection}" => $baseConfig]);
        DB::purge($connection);

        try {
            $product = $this->checkoutService->simulateOnlinePurchase(
                $productId,
                $quantity,
                $connection
            );

            return [
                'product_id' => $product->id,
                'name' => $product->name,
                'quantity' => $quantity,
                'stock_before' => $product->stock + $quantity,
                'stock_after' => $product->stock,
                'connection' => $connection,
            ];
        } finally {
            DB::purge($connection);
        }
    }

    /**
     * @throws CheckoutException
     */
    private function ensureSupportedDriver(): void
    {
        $defaultConnection = config('database.default');
        $driver = config("database.connections.{$defaultConnection}.driver");

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new CheckoutException(
                'Skenario demo membutuhkan koneksi MySQL/MariaDB (InnoDB) karena memakai koneksi database terpisah.',
                409
            );
        }
    }

    private function demoProductName(int $index): string
    {
        return sprintf('[DEMO] Barang %d', $index);
    }

    /**
     * @return array<int, string>
     */
    private function demoProductNames(): array
    {
        return array_map(
            fn (int $index) => $this->demoProductName($index),
            range(1, self::DEMO_PRODUCT_COUNT)
        );
    }

    /**
     * @return array{step: int, phase: string, message: string}
     */
    private function step(int $number, string $phase, string $message): array
    {
        return [
            'step' => $number,
            'phase' => $phase,
            'message' => $message,
        ];
    }
}
