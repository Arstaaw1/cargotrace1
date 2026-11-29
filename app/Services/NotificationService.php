<?php

namespace App\Services;

use App\Models\Notification;

class NotificationService
{
    public static function send(int $userId, string $title, string $message, string $type = 'info', ?int $shipmentId = null, ?string $actionUrl = null): Notification
    {
        return Notification::create([
            'user_id'     => $userId,
            'shipment_id' => $shipmentId,
            'title'       => $title,
            'message'     => $message,
            'type'        => $type,
            'action_url'  => $actionUrl,
            'is_read'     => false,
        ]);
    }
}
