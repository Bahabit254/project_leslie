<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;
    protected $fillable = 
    [
        'user_id', 
        'total_amount', 
        'payment_method' => PaymentMethod::class, 
        'payment_status' => PaymentStatus::class, 
        'status' => OrderStatus::class, 
        'currency', 
        'shipping_amount', 
        'shipping_method', 
        'notes'
];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function address()
    {
        return $this->hasMany(Address::class);
    }

    protected static function booted()
    {
        static::saving(function (Order $order) {
            if ($order->status === OrderStatus::COMPLETED) {
                throw new \Exception('Completed orders cannot be modified.');
            }
        });
    }

}
