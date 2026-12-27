<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

}
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
protected $fillable = [
    'name',
    'email',
    'password',
    'role',
];

// リレーション定義
public function attendanceRecords()
{
    return $this->hasMany(AttendanceRecord::class);
}

public function correctionRequests()
{
    return $this->hasMany(AttendanceCorrectionRequest::class, 'user_id');
}

public function reviewedRequests()
{
    return $this->hasMany(AttendanceCorrectionRequest::class, 'reviewer_id');
}