<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'branch_id',
        'role',
        'username',
        'email',
        'password',
        'first_name',
        'middle_name',
        'last_name',
        'contact_number',
        'address',
        'birthdate',
        'baptism_date',
        'salvation_date',
        'gender',
        'status',
        'profile_image',

    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
        'birthdate' => 'date',
    ];


    public function branch()
    {
        return $this->belongsTo(\App\Models\Branch::class, 'branch_id');
    }

    // In User model
public function refreshStatus()
{
    $missedCount = SundayServiceAttendance::where('user_id', $this->id)
        ->where('status', 'Missed')
        ->count();

    if ($missedCount >= 3) {
        $this->status = 'inactive';
    } else {
        $this->status = 'active';
    }

    $this->save();
}


}
