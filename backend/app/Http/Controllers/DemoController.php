<?php

namespace App\Http\Controllers;

use App\Exceptions\CheckoutException;
use App\Services\DemoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class DemoController extends Controller
{
    public function __construct(
        protected DemoService $demoService
    ) {}

    /**
     * Jalankan skenario demo edge case (the 30% hard problem).
     */
    public function edgeCase(): JsonResponse
    {
        try {
            $result = $this->demoService->runEdgeCaseDemo();

            return response()->json([
                'message' => $result['rollback']['success']
                    ? 'Demo selesai: checkout kasir di-rollback dengan benar.'
                    : 'Demo selesai, tetapi rollback tidak terverifikasi.',
                'data' => $result,
            ], 200);
        } catch (CheckoutException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], $e->getStatusCode());
        } catch (\Throwable $e) {
            Log::error('Demo edge case gagal dijalankan', [
                'exception' => $e,
            ]);

            return response()->json([
                'message' => 'Demo gagal dijalankan. Periksa log server untuk detail.',
            ], 500);
        }
    }
}
