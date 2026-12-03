<?php

namespace App\Http\Controllers;

use App\Exceptions\OrderException;
use App\Http\Requests\StoreOrderRequest;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService
    ) {}

    /**
     * Display a listing of all orders for Admin/Kasir.
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $orders = $this->orderService->getAllOrders(is_string($status) ? $status : null);

        return response()->json($orders);
    }

    /**
     * Create a new public online pre-order.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->createOrder($request->validated());

            return response()->json([
                'message' => 'Pesanan berhasil dibuat',
                'data' => $order,
            ], 201);
        } catch (OrderException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }

    /**
     * Display public order status by order code (with masked WhatsApp number).
     */
    public function show(string $code): JsonResponse
    {
        $order = $this->orderService->getPublicOrderByCode($code);

        if (!$order) {
            return response()->json([
                'message' => 'Pesanan tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'data' => $order,
        ]);
    }

    /**
     * Mark a waiting order as picked up and create a transaction without deducting stock.
     */
    public function pickup(int $id): JsonResponse
    {
        try {
            $order = $this->orderService->markAsPickedUp($id);

            return response()->json([
                'message' => 'Pesanan berhasil ditandai diambil',
                'data' => $order,
            ]);
        } catch (OrderException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }

    /**
     * Cancel a waiting order and restore product stock.
     */
    public function cancel(int $id): JsonResponse
    {
        try {
            $order = $this->orderService->cancelOrder($id);

            return response()->json([
                'message' => 'Pesanan berhasil dibatalkan',
                'data' => $order,
            ]);
        } catch (OrderException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }
}
