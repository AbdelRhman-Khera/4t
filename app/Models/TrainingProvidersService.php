<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingProvidersService extends Model
{
    use HasFactory;

    protected $table = 'training_providers_services'; // Specify table name if different from convention

    protected $fillable = [
        'training_provider_profile_id',
        'course_categories',
        'course_items',
    ];

    protected $casts = [
        'course_categories' => 'array', // Will be an array of objects
        'course_items' => 'array',      // Will be an array of objects
    ];

    // Relationships
    public function trainingProviderProfile()
    {
        return $this->belongsTo(TrainingProvidersProfile::class);
    }
    
    public function lectures()
{
    return $this->hasMany(Lecture::class); // يستخدم foreign key حسب اسم الجدول
}

    
    
}
