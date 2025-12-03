<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrainingProvidersProfile extends Model
{
    use HasFactory;

    protected $table = 'training_providers_profiles'; // Specify table name if different from convention

    protected $fillable = [
        'user_id',
        'company_name',
        'commercial_register',
        'fields_available',
        'rating',
        'profile_picture',
    ];

    protected $casts = [
        'fields_available' => 'array',
        'rating' => 'decimal:1',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

public function services()
{
    return $this->hasMany(TrainingProvidersService::class, 'training_provider_profile_id');
    // عدّل المفتاح هنا ليتوافق مع اسم العمود الحقيقي
}

}
