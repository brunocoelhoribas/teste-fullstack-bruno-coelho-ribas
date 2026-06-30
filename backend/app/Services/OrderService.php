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

            Cache::forget('order_metrics');

            event(new OrderStatusChanged($order, $currentStatus, $newStatus, $userId));

            return $order;
        });
    }
}
