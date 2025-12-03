<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hall extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'capacity',
        'address',
        'commercial_register',
        'price_per_person',
        'preparation_available',
        'images',
      'coffee_break',
        'video',
      'min_booking',
             'hall_periods',
        'cover_image',

    ];

    protected $casts = [
         'images' => 'array',
        'preparation_available' => 'boolean',
        'price_per_person' => 'decimal:2',
        'coffee_break' => 'boolean',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    
    public function hallProfile()
{
    return $this->belongsTo(HallProfile::class);
}


// app/Models/Hall.php

public function reservations()
{
    return $this->hasMany(HallReservation::class);
}

// app/Models/HallReservation.php

public function trainer()
{
    return $this->belongsTo(TrainerProfile::class, 'trainer_id');
}



    public function courses()
    {
        return $this->hasMany(Course::class);
    }

    public function trainingBags()
    {
        return $this->hasMany(TrainingBag::class);
    }
}
