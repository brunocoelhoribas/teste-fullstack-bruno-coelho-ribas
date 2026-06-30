<?php

declare(strict_types=1);


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Class Affiliate
 * @package App\Models
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string $status
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Order[] $orders
 * @mixin \Illuminate\Database\Eloquent\Builder
 */
class Affiliate extends Model
{
    use HasFactory;

    protected $fillable = [
        'id',
        'name',
        'email',
        'status',
    ];

    public $incrementing = false;

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
