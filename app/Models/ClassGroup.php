<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassGroup extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'status',
    ];

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function staffMembers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot(['staff_role', 'assigned_at'])
            ->withTimestamps();
    }

    public function teachers(): BelongsToMany
    {
        return $this->staffMembers()->wherePivot('staff_role', 'teacher');
    }
}
