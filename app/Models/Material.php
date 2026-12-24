<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    protected $fillable = [
        'class_room_id',
        'teacher_id',
        'title',
        'description',
        'content',
        'file_path',
        'original_filename',
        'video_url',
        'order_number',
        'status',
        'duration',
        'media_caption',
    ];

    protected function casts(): array
    {
        return [
            'order_number' => 'integer',
        ];
    }

    public function classRoom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_room_id');
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function completions(): HasMany
    {
        return $this->hasMany(MaterialCompletion::class, 'material_id');
    }
}
