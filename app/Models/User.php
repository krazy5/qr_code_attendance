<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    
    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    public function markedAttendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'marked_by_user_id');
    }

    public function generatedQrCodes(): HasMany
    {
        return $this->hasMany(QrCode::class, 'generated_by_user_id');
    }

    public function classGroups(): BelongsToMany
    {
        return $this->belongsToMany(ClassGroup::class)
            ->withPivot(['staff_role', 'assigned_at'])
            ->withTimestamps();
    }

    public function taughtClassGroups(): BelongsToMany
    {
        return $this->classGroups()->wherePivot('staff_role', 'teacher');
    }
}
