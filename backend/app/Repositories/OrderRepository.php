<?php

declare(strict_types=1);


namespace App\Repositories;

use App\Models\Order;
use App\Models\Affiliate;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrderRepository
{
    public function getPaginatedOrders(array $filters, string $sortBy = 'created_at', string $sortDir = 'desc'): LengthAwarePaginator
    {
        $query = Order::query()
            ->with(['affiliate', 'items.product'])
            ->select('orders.*')
            ->selectSub(function ($q) {
                $q->selectRaw('COALESCE(SUM(quantity * price), 0)')
                    ->from('order_items')
                    ->whereColumn('order_items.order_id', 'orders.id');
            }, 'total_value');

        if (!empty($filters['affiliate_id'])) {
            $query->where('affiliate_id', $filters['affiliate_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (isset($filters['min_value'])) {
            $query->whereHas('items', function ($q) use ($filters) {
                $q->select('order_id')
                    ->groupBy('order_id')
                    ->havingRaw('SUM(quantity * price) >= ?', [$filters['min_value']]);
            });
        }

        if (isset($filters['max_value'])) {
            $query->whereHas('items', function ($q) use ($filters) {
                $q->select('order_id')
                    ->groupBy('order_id')
                    ->havingRaw('SUM(quantity * price) <= ?', [$filters['max_value']]);
            });
        }

        $allowedSort = ['id', 'status', 'created_at', 'total_value'];
        if (in_array($sortBy, $allowedSort)) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            $query->orderBy('created_at', 'desc');
        }

        return $query->paginate(20);
    }

    public function findById(int $id): ?Order
    {
        return Order::with(['affiliate', 'items.product', 'statusLogs'])->find($id);
    }

    public function getMetrics(): array
    {
        $totals = Order::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($item) => [
                ($item->status instanceof \BackedEnum ? $item->status->value : $item->status) => $item->count
            ])
            ->toArray();

        $revenue = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereNull('orders.deleted_at')
            ->whereIn('orders.status', ['approved', 'refunded'])
            ->selectRaw("SUM(CASE WHEN orders.status = 'approved' THEN quantity * price ELSE 0 END) as approved_revenue")
            ->selectRaw("SUM(CASE WHEN orders.status = 'refunded' THEN quantity * price ELSE 0 END) as refunded_revenue")
            ->first();

        $totalOrders = array_sum($totals);
        $approvedCount = $totals['approved'] ?? 0;
        $cancelledCount = $totals['cancelled'] ?? 0;

        return [
            'total_orders' => $totalOrders,
            'status_counts' => [
                'pending' => $totals['pending'] ?? 0,
                'approved' => $approvedCount,
                'cancelled' => $cancelledCount,
                'refunded' => $totals['refunded'] ?? 0,
            ],
            'approved_revenue' => $approvedRevenue = (float) ($revenue->approved_revenue ?? 0),
            'refunded_revenue' => $refundedRevenue = (float) ($revenue->refunded_revenue ?? 0),
            'net_revenue' => $approvedRevenue - $refundedRevenue,
        ];
    }

    public function getAffiliateSummary(int $affiliateId): array
    {
        $affiliate = Affiliate::findOrFail($affiliateId);

        $stats = DB::table('orders')
            ->where('affiliate_id', $affiliateId)
            ->whereNull('deleted_at')
            ->selectRaw('count(*) as total_count')
            ->selectRaw("count(case when status = 'cancelled' then 1 end) as cancelled_count")
            ->first();

        $revenueData = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.affiliate_id', $affiliateId)
            ->whereNull('orders.deleted_at')
            ->whereIn('orders.status', ['approved', 'refunded'])
            ->selectRaw('SUM(quantity * price) as total_revenue')
            ->first();

        $totalCount = $stats->total_count ?? 0;
        $cancelledCount = $stats->cancelled_count ?? 0;
        $totalRevenue = (float) ($revenueData->total_revenue ?? 0);

        return [
            'affiliate' => [
                'id' => $affiliate->id,
                'name' => $affiliate->name,
                'email' => $affiliate->email,
            ],
            'total_orders' => $totalCount,
            'total_revenue' => $totalRevenue,
            'average_ticket' => $totalCount > 0 ? $totalRevenue / $totalCount : 0.0,
            'cancellation_rate' => $totalCount > 0 ? ($cancelledCount / $totalCount) * 100 : 0.0,
        ];
    }
}
