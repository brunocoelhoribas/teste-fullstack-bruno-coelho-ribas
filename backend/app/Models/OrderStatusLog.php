<?php

declare(strict_types=1);


namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Class OrderStatusLog
 * @package App\Models
 * @property int $id
 * @property int $order_id
 * @property \App\Enums\OrderStatus $previous_status
 * @property \App\Enums\OrderStatus $new_status
 * @property int|null $user_id
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read \App\Models\Order $order
 * @mixin \Illuminate\Database\Eloquent\Builder
 */
class OrderStatusLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'previous_status',
        'new_status',
        'user_id',
    ];

    protected $casts = [
        'previous_status' => OrderStatus::class,
        'new_status' => OrderStatus::class,
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
