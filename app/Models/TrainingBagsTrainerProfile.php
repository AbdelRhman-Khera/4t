<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingBagsTrainerProfile extends Model
{
    use HasFactory;

    protected $table = 'training_bags_trainers_profiles'; // Specify table name if different from convention

    protected $fillable = [
        'user_id',
        'application_form',
        'cv',
        'price',
        'category_id',
        'name',
        'commercial_register',
        'profile_picture',
        'rating',
    ];

    protected $casts = [
        'price' => 'decimal:2',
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

    public function trainingBags()
    {
        return $this->hasMany(TrainingBag::class, 'training_bags_trainer_id');
    }
}
