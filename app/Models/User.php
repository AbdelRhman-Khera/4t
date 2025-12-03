<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role',
        'application_form',
        'cv',
        'Registration_role',
        'training_Fields',
        'city',
        'price_per_day',
        'service_price',
        'profile_picture',
        'rating',
        'commercial_register',
        'fields_available',
        'company_name',
        'address',
        'status',
        'IPN',
        'status_expires_at',
        'status_reason',  
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'training_Fields' => 'array',
        'fields_available' => 'array',
        'price_per_day' => 'decimal:2',
        'service_price' => 'decimal:2',
        'rating' => 'float',
    ];

    // العلاقات
    public function trainersProfile()
    {
        return $this->hasOne(TrainersProfile::class);
    }

    public function halls()
    {
        return $this->hasMany(Hall::class);
    }

    public function trainingBagsTrainerProfile()
    {
        return $this->hasOne(TrainingBagsTrainerProfile::class);
    }

    public function trainingProvidersProfile()
    {
        return $this->hasOne(TrainingProvidersProfile::class);
    }

    public function otherServiceProvider()
    {
        return $this->hasOne(OtherServiceProvider::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
    public function hallProfile()
{
    return $this->hasOne(HallProfile::class);
}


public function subscriptions()
{
    return $this->hasMany(\App\Models\Subscription::class);
}

    public function previousProjects()
    {
        return $this->hasMany(PreviousProject::class);
    }
    
    public function payments()
{
    return $this->hasMany(Payment::class);
}

}
