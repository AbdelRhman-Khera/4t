<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Collection extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'request_name',
        'description',
        'total_paid',
        'total_discount',
        'net_total',
        'platform_fee_percent',
        'tax_amount_percent',
        'total_payments',
        'type', 
        'status', 
         'email',       
         'phone',
         'IPN',
        
    ];
    
    public function user()
{
    return $this->belongsTo(User::class);
}

}
