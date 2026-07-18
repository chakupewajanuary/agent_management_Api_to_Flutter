<?php

namespace App\Services;

use App\Models\Notification;

class NotificationService
{
    public static function send(
        int $userId,
        string $title,
        string $message,
        string $type = 'system',
        string $priority = 'low',
        ?string $action = null,
        ?int $referenceId = null
    ) {
        Notification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'notification_type' => $type,
            'priority' => $priority,
            'action' => $action,
            'reference_id' => $referenceId,
            'is_read' => false,
        ]);
    }
}