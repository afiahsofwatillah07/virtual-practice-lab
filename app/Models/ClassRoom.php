<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassRoom extends Model
{
    protected $fillable = [
        'teacher_id',
        'name',
        'subject',
        'grade_level',
        'major',
        'academic_year',
        'semester',
        'description',
        'class_code',
        'invitation_token',
        'status',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ClassMember::class, 'class_room_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'class_members', 'class_room_id', 'student_id')
            ->withPivot('joined_at')
            ->withTimestamps();
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(ClassInvitation::class, 'class_room_id');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(Material::class, 'class_room_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class, 'class_room_id');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(ClassAnnouncement::class, 'class_room_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'class_room_id');
    }
}
