<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Http\Requests\PublicCheckoutRequest;
use App\Services\CheckoutService;
use Illuminate\Http\JsonResponse;

class PublicCheckoutController extends Controller
{
    public function __construct(
        protected CheckoutService $checkoutService
    ) {}

    /**
     * Handle optional public catalog checkout.
     */
    public function checkout(PublicCheckoutRequest $request): JsonResponse
    {
        if (! config('koperasi.public_checkout')) {
            abort(404);
        }

        try {
            $transaction = $this->checkoutService->checkout($request->validated('items'));
            $transaction->load('items.product');

            return response()->json([
                'message' => 'Checkout berhasil',
                'data' => [
                    'id' => $transaction->id,
                    'total' => $transaction->total,
                    'items' => $transaction->items->map(fn ($item) => [
                        'name' => $item->product->name,
                        'quantity' => $item->quantity,
                        'subtotal' => $item->subtotal,
                    ])->values(),
                ],
            ], 201);
        } catch (CheckoutException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        }
    }
}
