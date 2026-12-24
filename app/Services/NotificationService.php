<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Notification;

class NotificationService
{
    public function notify(int $userId, string $title, string $message, string $type = 'info', array $data = []): Notification
    {
        return Notification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
        ]);
    }

    public function notifyMany(iterable $userIds, string $title, string $message, string $type = 'info', array $data = []): void
    {
        foreach ($userIds as $userId) {
            $this->notify((int) $userId, $title, $message, $type, $data);
        }
    }

    public function logActivity(?int $userId, ?int $classRoomId, string $action, string $description, ?string $meta = null): ActivityLog
    {
        return ActivityLog::create([
            'user_id' => $userId,
            'class_room_id' => $classRoomId,
            'action' => $action,
            'description' => $description,
            'meta' => $meta,
        ]);
    }
}
