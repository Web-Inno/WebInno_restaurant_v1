<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromotionRedemption extends Model
{
    protected $fillable = [
        'customer_coupon_id',
        'order_id',
        'discount_amount',
        'reversed_at',

    ];

    protected function casts(): array
    {
        return [
            'discount_amount' => 'decimal:2',
            'reversed_at' => 'datetime',

        ];
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(CustomerCoupon::class, 'customer_coupon_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
