<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_number', 'customer_name', 'customer_email',
        'customer_phone', 'shipping_address', 'total', 'status',
        'payment_method', 'payment_status', 'transaction_id',
        'pidx', 'esewa_transaction_uuid',
    ];

    protected $casts = [
        'total' => 'float',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
