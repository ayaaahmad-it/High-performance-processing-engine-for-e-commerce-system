<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',     // هذا foreign key - يبقى
        'product_id',
        'quantity',
        'price'        // ⭐ مهم جداً - سعر المنتج وقت الشراء
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}