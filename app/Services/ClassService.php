<?php

namespace App\Services;

use App\Models\ClassRoom;
use Illuminate\Support\Str;

class ClassService
{
    public function generateUniqueClassCode(string $subject, string $gradeLevel): string
    {
        $words = preg_split('/\s+/', trim($subject)) ?: [];
        $prefix = '';
        foreach ($words as $word) {
            $prefix .= strtoupper(substr($word, 0, 1));
        }
        $prefix = substr(preg_replace('/[^A-Z]/', '', $prefix) ?: 'VPL', 0, 3);
        $grade = strtoupper(preg_replace('/[^A-Z0-9]/', '', $gradeLevel) ?: 'X');

        do {
            $code = sprintf('%s-%s-%s', $prefix, $grade, strtoupper(Str::random(4)));
        } while (ClassRoom::where('class_code', $code)->exists());

        return $code;
    }

    public function generateUniqueInvitationToken(): string
    {
        do {
            $token = Str::random(32);
        } while (
            ClassRoom::where('invitation_token', $token)->exists()
            || \App\Models\ClassInvitation::where('token', $token)->exists()
        );

        return $token;
    }
}
