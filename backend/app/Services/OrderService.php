<?php

declare(strict_types=1);


namespace App\Services;

use App\Enums\OrderStatus;
use App\Events\OrderStatusChanged;
use App\Models\Order;
use App\Repositories\OrderRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(protected OrderRepository $orderRepository) {}

    public function updateStatus(int $orderId, OrderStatus $newStatus, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($orderId, $newStatus, $userId) {
            $order = $this->orderRepository->findById($orderId);
            if (!$order) {
                throw ValidationException::withMessages(['order' => ['Order not found.']]);
            }

            $currentStatus = $order->status;

            if ($currentStatus === $newStatus) {
                return $order;
            }

            $isValid = false;
            if ($currentStatus === OrderStatus::PENDING) {
                $isValid = in_array($newStatus, [OrderStatus::APPROVED, OrderStatus::CANCELLED], true);
            } elseif ($currentStatus === OrderStatus::APPROVED) {
                $isValid = $newStatus === OrderStatus::REFUNDED;
            }

            if (!$isValid) {
                throw ValidationException::withMessages([
                    'status' => ["Transition from {$currentStatus->value} to {$newStatus->value} is invalid."]
                ]);
            }

            $order->status = $newStatus;
            $order->save();

            $order->statusLogs()->create([
                'previous_status' => $currentStatus,
                'new_status' => $newStatus,
                'user_id' => $userId,
            ]);

            $this->updateMetricsCache($order, $currentStatus, $newStatus);

            event(new OrderStatusChanged($order, $currentStatus, $newStatus, $userId));

            return $order;
        });
    }

    protected function updateMetricsCache(Order $order, OrderStatus $previousStatus, OrderStatus $newStatus): void
    {
        if (app()->environment('testing')) {
            Cache::forget('order_metrics');
            return;
        }

        if (!Cache::has('order_metrics')) {
            return;
        }

        $metrics = Cache::get('order_metrics');
        if (!is_array($metrics)) {
            Cache::forget('order_metrics');
            return;
        }

        $prevKey = $previousStatus->value;
        $newKey = $newStatus->value;

        // Update status counts
        if (isset($metrics['status_counts'][$prevKey])) {
            $metrics['status_counts'][$prevKey] = max(0, $metrics['status_counts'][$prevKey] - 1);
        }
        if (isset($metrics['status_counts'][$newKey])) {
            $metrics['status_counts'][$newKey] += 1;
        }

        // Update revenue
        $totalValue = $order->total_value;

        if ($previousStatus === OrderStatus::PENDING && $newStatus === OrderStatus::APPROVED) {
            $metrics['approved_revenue'] += $totalValue;
        } elseif ($previousStatus === OrderStatus::APPROVED && $newStatus === OrderStatus::REFUNDED) {
            $metrics['approved_revenue'] = max(0.0, $metrics['approved_revenue'] - $totalValue);
            $metrics['refunded_revenue'] += $totalValue;
        }

        $metrics['net_revenue'] = $metrics['approved_revenue'] - $metrics['refunded_revenue'];

        Cache::put('order_metrics', $metrics, 300);
    }
}
