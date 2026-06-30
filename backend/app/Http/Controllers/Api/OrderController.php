<?php

declare(strict_types=1);


namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\IndexOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class OrderController extends Controller
{
    public function __construct(
        protected OrderRepository $orderRepository,
        protected OrderService $orderService
    ) {}

    public function index(IndexOrderRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $sortBy = $request->input('sort_by', 'created_at');
        $sortDir = $request->input('sort_dir', 'desc');

        $orders = $this->orderRepository->getPaginatedOrders($filters, $sortBy, $sortDir);

        $meta = [
            'current_page' => $orders->currentPage(),
            'last_page' => $orders->lastPage(),
            'per_page' => $orders->perPage(),
            'total' => $orders->total(),
        ];

        // Format items to append computed total value dynamically
        $items = collect($orders->items())->map(function ($order) {
            $data = $order->toArray();
            $data['total_value'] = $order->total_value;
            return $data;
        });

        return $this->successResponse($items, $meta);
    }

    public function show(int $id): JsonResponse
    {
        $order = $this->orderRepository->findById($id);

        if (!$order) {
            return $this->errorResponse(['message' => 'Order not found.'], 404);
        }

        $data = $order->toArray();
        $data['total_value'] = $order->total_value;

        return $this->successResponse($data);
    }

    public function metrics(): JsonResponse
    {
        $startTime = microtime(true);

        $isCached = Cache::has('order_metrics');

        $metrics = Cache::remember('order_metrics', 300, function () {
            return $this->orderRepository->getMetrics();
        });

        // Add execution/cached info for frontend indicator
        $meta = [
            'cached_at' => now()->toIso8601String(),
            'execution_time_ms' => round((microtime(true) - $startTime) * 1000, 2),
            'source' => $isCached ? 'cache' : 'database',
        ];

        return $this->successResponse($metrics, $meta);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, int $id): JsonResponse
    {
        $status = OrderStatus::from($request->status);
        
        // Simulating the user responsible for status transition auditing (e.g. system or authenticated user)
        $userId = 1; 

        $order = $this->orderService->updateStatus($id, $status, $userId);

        $data = $order->toArray();
        $data['total_value'] = $order->total_value;

        return $this->successResponse($data);
    }
}
