<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HallReservation extends Model
{
protected $fillable = [
    'hall_id',
  'user_id',
    'trainer_id',
    'training_bags_trainer_id',
    'course_id',
    'training_bag_id', // ✅ أضف هذا
    'moyasar_payment_id',
    'payment_status',
    'date',
    'end_date',
    'start_time',
    'end_time',
];

public function trainingBag()
{
    return $this->belongsTo(TrainingBag::class, 'training_bag_id');
}

    public function hall()
    {
        return $this->belongsTo(Hall::class);
    }
    public function trainingBagsTrainer()
    {
        return $this->belongsTo(TrainingBagsTrainerProfile::class, 'training_bags_trainer_id');
    }

public function user()
{
    return $this->belongsTo(User::class);
}

    public function trainer()
    {
        return $this->belongsTo(TrainersProfile::class, 'trainer_id');
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }
    
        public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'subscribable');
    }
}
