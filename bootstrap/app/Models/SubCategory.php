<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'icon',
        'description',
        'main_category_id',
    ];

    // Relationships
    public function mainCategory()
    {
        return $this->belongsTo(MainCategory::class);
    }

    public function trainersProfiles()
    {
        return $this->hasMany(TrainersProfile::class, 'category_id');
    }

    public function trainingBagsTrainerProfiles()
    {
        return $this->hasMany(TrainingBagsTrainerProfile::class, 'category_id');
    }

    public function otherServiceProviders()
    {
        return $this->hasMany(OtherServiceProvider::class, 'category_id');
    }
}
