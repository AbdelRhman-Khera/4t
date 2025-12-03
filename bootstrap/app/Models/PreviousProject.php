<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PreviousProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'other_service_provider_id',
        'image',
    ];

    // Relationships
    public function otherServiceProvider()
    {
        return $this->belongsTo(OtherServiceProvider::class);
    }
}
