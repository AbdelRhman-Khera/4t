<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Payment extends Model
{
    protected $fillable = [
        'user_id',
        'transaction_id',
        'status',
        'amount',
        'currency',
        'card_last4',
        'name_on_card',
        'phone',
        'gateway_response',
        'subscribable_type',
        'subscribable_id',
    ];

    protected $casts = [
        'gateway_response' => 'array',
    ];

    // علاقة Polymorphic مع أي خدمة
    public function subscribable(): MorphTo
    {
        return $this->morphTo();
    }

public function course()
{
    return $this->belongsTo(Course::class, 'course_id');
}


    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
