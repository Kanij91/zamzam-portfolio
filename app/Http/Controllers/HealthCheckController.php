<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class HealthCheckController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $timestamp = now()->toIso8601String();

        try {
            DB::select('select 1');

            return response()
                ->json([
                    'status' => 'ok',
                    'database' => 'ok',
                    'timestamp' => $timestamp,
                ], 200)
                ->header('Cache-Control', 'no-store');
        } catch (Throwable $exception) {
            Log::error('Healthcheck database probe failed.', [
                'message' => $exception->getMessage(),
            ]);

            return response()
                ->json([
                    'status' => 'error',
                    'database' => 'error',
                    'timestamp' => $timestamp,
                ], 503)
                ->header('Cache-Control', 'no-store');
        }
    }
}
