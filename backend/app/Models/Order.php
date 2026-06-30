<?php

declare(strict_types=1);


namespace App\Models;

use App\Enums;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Class Order
 * @package App\Models
 * @property int $id
 * @property int $affiliate_id
 * @property \App\Enums\OrderStatus $status
 * @property-read float $total_value
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read \App\Models\Affiliate $affiliate
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\OrderItem[] $items
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\OrderStatusLog[] $statusLogs
 * @mixin \Illuminate\Database\Eloquent\Builder
 */
class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'id',
        'affiliate_id',
        'status',
        'created_at',
    ];

    public $incrementing = false;

    protected $casts = [
        'status' => Enums\OrderStatus::class,
    ];

    public function affiliate(): BelongsTo
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(OrderStatusLog::class);
    }

    public function getTotalValueAttribute(): float
    {
        return (float) $this->items->sum(fn ($item) => $item->quantity * $item->price);
    }
}
