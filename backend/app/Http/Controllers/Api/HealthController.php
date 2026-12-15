<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDOException;

class HealthController
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::connection()->select('SELECT 1');
        } catch (PDOException) {
            Log::warning('Health check database gagal.', ['connection' => config('database.default')]);

            return response()->json(['message' => 'Database sedang tidak tersedia.'], 503);
        }

        return response()->json(['data' => ['status' => 'ok']]);
    }
}
