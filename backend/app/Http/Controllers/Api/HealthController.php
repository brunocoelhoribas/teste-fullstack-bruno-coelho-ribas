<?php

declare(strict_types=1);


namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\QueueHeartbeatJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function index(): JsonResponse
    {
        $dbStatus = 'error';
        $dbError = null;
        try {
            DB::connection()->getPdo();
            $dbStatus = 'ok';
        } catch (\Exception $e) {
            $dbError = $e->getMessage();
        }

        $redisStatus = 'error';
        $redisError = null;
        try {
            Cache::put('health_ping', 'pong', 10);
            if (Cache::get('health_ping') === 'pong') {
                $redisStatus = 'ok';
            }
        } catch (\Exception $e) {
            $redisError = $e->getMessage();
        }

        $workerStatus = 'inactive';
        try {
            $heartbeat = Cache::get('queue_worker_heartbeat');
            
            // Dispatch heartbeat job if missing or old to trigger worker activity
            if ($heartbeat === null || (now()->timestamp - $heartbeat) > 60) {
                QueueHeartbeatJob::dispatch();
            }

            if ($heartbeat !== null && (now()->timestamp - $heartbeat) <= 300) {
                $workerStatus = 'active';
            }
        } catch (\Exception $e) {
            // Cache error might affect this, we handle it gracefully
        }

        $data = [
            'database' => [
                'status' => $dbStatus,
                'error' => $dbError,
            ],
            'redis' => [
                'status' => $redisStatus,
                'error' => $redisError,
            ],
            'worker' => [
                'status' => $workerStatus,
            ],
        ];

        $statusCode = ($dbStatus === 'ok' && $redisStatus === 'ok') ? 200 : 503;

        return response()->json([
            'data' => $data,
            'meta' => null,
            'errors' => $statusCode === 200 ? null : ['message' => 'One or more backend services are down.'],
        ], $statusCode);
    }
}
