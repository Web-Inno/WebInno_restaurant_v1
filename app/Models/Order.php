<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['table_id', 'order_number', 'status', 'subtotal', 'notes'];

    protected function casts(): array
    {
        return ['subtotal' => 'decimal:2'];
    }

    public function table()
    {
        return $this->belongsTo(Table::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
