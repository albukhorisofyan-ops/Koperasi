<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\Order;
use App\Models\Product;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class OrderService
{
    private const MAX_ITEM_TYPES = 5;
    private const MAX_QUANTITY_PER_PRODUCT = 10;

    /**
     * Create an online pre-order with ACID transaction, deadlock-safe product sorting,
     * row locking (lockForUpdate), and immediate stock deduction.
     *
     * @param  array{
     *     customer_name: string,
     *     customer_phone: string,
     *     items: array<int, array{product_id: int, quantity: int}>
     * }  $data
     * @throws OrderException
     */
    public function createOrder(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            // 1. Gabungkan kuantitas untuk product_id yang sama
            $groupedQuantities = [];
            foreach ($data['items'] as $item) {
                $productId = (int) $item['product_id'];
                $quantity = (int) $item['quantity'];
                $groupedQuantities[$productId] = ($groupedQuantities[$productId] ?? 0) + $quantity;
            }

            if (count($groupedQuantities) > self::MAX_ITEM_TYPES) {
                throw new OrderException('Pesanan maksimal berisi 5 jenis barang.', 422);
            }

            foreach ($groupedQuantities as $quantity) {
                if ($quantity < 1 || $quantity > self::MAX_QUANTITY_PER_PRODUCT) {
                    throw new OrderException('Jumlah per barang harus antara 1 sampai 10 pcs.', 422);
                }
            }

            // 2. Urutkan berdasarkan product_id untuk mencegah deadlock dengan checkout/pesanan lain
            ksort($groupedQuantities);

            $total = 0;
            $itemsToCreate = [];

            // 3. Kunci baris produk dengan lockForUpdate() dan validasi ketersediaan stok
            foreach ($groupedQuantities as $productId => $quantity) {
                $product = Product::where('id', $productId)
                    ->lockForUpdate()
                    ->first();

                if (!$product) {
                    throw new OrderException('Barang tidak ditemukan', 404);
                }

                if (!$product->is_active) {
                    throw new OrderException("Barang {$product->name} tidak tersedia", 409);
                }

                if ($product->stock < $quantity) {
                    throw new OrderException("Stok {$product->name} tidak cukup", 409);
                }

                // Kurangi stok saat pesanan dibuat agar tidak bentrok dengan kasir/pesanan lain
                $product->stock -= $quantity;
                $product->save();

                // Hitung harga dari database (jangan percaya harga dari klien)
                $priceAtOrder = $product->price;
                $subtotal = $priceAtOrder * $quantity;
                $total += $subtotal;

                $itemsToCreate[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'price_at_order' => $priceAtOrder,
                    'subtotal' => $subtotal,
                ];
            }

            // 4. Buat header pesanan dengan kode unik PO-XXXXXX
            $order = Order::create([
                'code' => $this->generateUniqueCode(),
                'customer_name' => trim($data['customer_name']),
                'customer_phone' => $data['customer_phone'],
                'status' => Order::STATUS_MENUNGGU,
                'total' => $total,
            ]);

            // 5. Buat detail item pesanan
            foreach ($itemsToCreate as $itemData) {
                $order->items()->create($itemData);
            }

            return $order->load('items.product');
        });
    }

    /**
     * Find a public order by its unique code, with WhatsApp number masked.
     *
     * @return array<string, mixed>|null
     */
    public function getPublicOrderByCode(string $code): ?array
    {
        $normalizedCode = strtoupper(trim($code));

        $order = Order::with('items.product')
            ->where('code', $normalizedCode)
            ->first();

        if (!$order) {
            return null;
        }

        return [
            'id' => $order->id,
            'code' => $order->code,
            'customer_name' => $order->customer_name,
            'customer_phone' => $this->maskPhone($order->customer_phone),
            'status' => $order->status,
            'total' => $order->total,
            'created_at' => $order->created_at,
            'updated_at' => $order->updated_at,
            'items' => $order->items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product?->name,
                    'quantity' => $item->quantity,
                    'price_at_order' => $item->price_at_order,
                    'subtotal' => $item->subtotal,
                ];
            })->values()->all(),
        ];
    }

    /**
     * Get all orders for Admin/Kasir, optionally filtered by status.
     *
     * @return Collection<int, Order>
     */
    public function getAllOrders(?string $status = null): Collection
    {
        $query = Order::with(['items.product', 'transaction'])
            ->orderBy('id', 'desc');

        $allowedStatuses = [
            Order::STATUS_MENUNGGU,
            Order::STATUS_DIAMBIL,
            Order::STATUS_DIBATALKAN,
        ];

        if ($status !== null && in_array($status, $allowedStatuses, true)) {
            $query->where('status', $status);
        }

        return $query->get();
    }

    /**
     * Mark a waiting order as picked up and record a transaction WITHOUT deducting stock again.
     *
     * @throws OrderException
     */
    public function markAsPickedUp(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            $order = Order::with('items')
                ->where('id', $orderId)
                ->lockForUpdate()
                ->first();

            if (!$order) {
                throw new OrderException('Pesanan tidak ditemukan', 404);
            }

            if ($order->status !== Order::STATUS_MENUNGGU) {
                throw new OrderException("Pesanan dengan status '{$order->status}' tidak dapat ditandai diambil", 409);
            }

            $transaction = Transaction::create([
                'total' => $order->total,
            ]);

            foreach ($order->items as $item) {
                $transaction->items()->create([
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'price_at_purchase' => $item->price_at_order,
                    'subtotal' => $item->subtotal,
                ]);
            }

            $order->status = Order::STATUS_DIAMBIL;
            $order->transaction_id = $transaction->id;
            $order->save();

            return $order->load(['items.product', 'transaction.items.product']);
        });
    }

    /**
     * Cancel a waiting order and restore product stock exactly once.
     *
     * @throws OrderException
     */
    public function cancelOrder(int $orderId): Order
    {
        return DB::transaction(function () use ($orderId) {
            $order = Order::with('items')
                ->where('id', $orderId)
                ->lockForUpdate()
                ->first();

            if (!$order) {
                throw new OrderException('Pesanan tidak ditemukan', 404);
            }

            if ($order->status !== Order::STATUS_MENUNGGU) {
                throw new OrderException("Pesanan dengan status '{$order->status}' tidak dapat dibatalkan", 409);
            }

            // Urutkan berdasarkan product_id sebelum mengunci baris produk untuk mencegah deadlock
            $sortedItems = $order->items->sortBy('product_id');

            foreach ($sortedItems as $item) {
                $product = Product::where('id', $item->product_id)
                    ->lockForUpdate()
                    ->first();

                if ($product) {
                    $product->stock += $item->quantity;
                    $product->save();
                }
            }

            $order->status = Order::STATUS_DIBATALKAN;
            $order->save();

            return $order->load('items.product');
        });
    }

    /**
     * Mask a WhatsApp number so middle digits are hidden (e.g., 0812*****890).
     */
    public function maskPhone(string $phone): string
    {
        $length = strlen($phone);
        if ($length <= 6) {
            return str_repeat('*', $length);
        }

        $prefixLength = 4;
        $suffixLength = 3;
        $maskedLength = max(1, $length - $prefixLength - $suffixLength);

        return substr($phone, 0, $prefixLength)
            . str_repeat('*', $maskedLength)
            . substr($phone, -$suffixLength);
    }

    /**
     * Generate a unique order code formatted as PO-XXXXXX.
     */
    private function generateUniqueCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }
            $code = 'PO-' . $suffix;
        } while (Order::where('code', $code)->exists());

        return $code;
    }
}
