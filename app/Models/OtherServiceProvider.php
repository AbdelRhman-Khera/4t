<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OtherServiceProvider extends Model
{
    use HasFactory;

    protected $table = 'other_service_providers'; // Specify table name if different from convention

    protected $fillable = [
        'user_id',
        'company_name',
        'commercial_register',
        'price',
        'category_id',
        'application_form',
        'cv',
        'address',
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

    public function previousProjects()
    {
        return $this->hasMany(PreviousProject::class);
    }

    public function otherServices()
    {
        return $this->hasMany(OtherService::class);
    }

}
