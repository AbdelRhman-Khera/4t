<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainersProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'application_form',
        'cv',
        'category_id',
        'training_fields',
        'city',
        'price_per_day',
        'profile_picture',
        'rating',
    ];

    protected $casts = [
        'training_fields' => 'array', // Cast JSON to array
        'rating' => 'decimal:1',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(SubCategory::class, 'category_id');
    }

    public function courses()
    {
        return $this->hasMany(Course::class, 'trainer_id');
    }
}
