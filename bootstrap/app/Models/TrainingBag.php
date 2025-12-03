<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingBag extends Model
{
    use HasFactory;

    protected $fillable = [
        'training_bags_trainer_id',
        'hall_id',
        'description',
        'date',
        'time',
        'price', 
    ];

    protected $casts = [
        'date' => 'date',
        'time' => 'datetime',
    ];

    // Relationships
    public function trainingBagsTrainerProfile()
    {
        return $this->belongsTo(TrainingBagsTrainerProfile::class, 'training_bags_trainer_id');
    }

    public function hall()
    {
        return $this->belongsTo(Hall::class);
    }
}
