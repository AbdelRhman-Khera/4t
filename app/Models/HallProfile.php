<?php

// app/Models/HallProfile.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HallProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'license',
         "profile_picture",
        'city',
        'address',
        'capacity',
        'price_per_day',
        'description',
        'coffee_break',
    ];

    protected $casts = [

        'coffee_break' => 'boolean',   
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function halls()
    {
        return $this->hasMany(Hall::class, 'user_id', 'user_id');
    }
}
