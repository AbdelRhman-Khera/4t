<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OtherService extends Model
{
    use HasFactory;

    protected $fillable = [
        'other_service_provider_id',
        'description',
        'date',
        'time',
        'name',
        'price',
    ];

    protected $casts = [
        'date' => 'date',
        'time' => 'datetime',
    ];

    // Relationships
    public function otherServiceProvider()
    {
        return $this->belongsTo(OtherServiceProvider::class);
    }
    
}
