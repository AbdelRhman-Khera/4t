<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $fillable = [
        'trainer_id',
        'hall_id',
        'date',
        'start_time',
        'end_time',
        'description',
        'lecture_count',      
        'duration_hours',     
        'price',  
        'name',              
    ];

    protected $casts = [
        'date' => 'date',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'duration_hours' => 'float',  
        'price' => 'float',           
    ];

    // العلاقات
    public function trainer()
    {
        return $this->belongsTo(TrainersProfile::class, 'trainer_id');
    }

    public function hall()
    {
        return $this->belongsTo(Hall::class);
    }


public function user()
{
    return $this->belongsTo(User::class, 'user_id');
}

    public function lectures()
    {
        return $this->hasMany(Lecture::class);
    }
}
