<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Subscription extends Model
{
    protected $fillable = [
        'user_id',
        'subscribable_type',
        'subscribable_id',
        'status', 
        'payment_id',
        'description',
        'start_date', 
        'end_date',   
        'num_of_days',
        'start_time',       
        'end_time',         
        'city',    
        'schedules',
      
    ];

  protected $casts = [
    'start_date' => 'datetime',
    'end_date' => 'datetime',
    'schedules' => 'array', // <- يحول JSON تلقائيًا إلى array والعكس
];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subscribable(): MorphTo
    {
        return $this->morphTo();
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}