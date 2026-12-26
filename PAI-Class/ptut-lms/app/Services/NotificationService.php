<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Notification;

class NotificationService
{
    public static function create(string $userId, string $type, string $title, string $body, array $meta = []): void
    {
        Notification::create([
            'userId' => $userId,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'meta' => $meta,
            'read' => false,
            'readAt' => null,
        ]);
    }

    public static function createMany(array $userIds, string $type, string $title, string $body, array $meta = []): void
    {
        $docs = [];
        foreach (array_unique($userIds) as $userId) {
            $docs[] = [
                'userId' => $userId,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'meta' => $meta,
                'read' => false,
                'readAt' => null,
            ];
        }
        if ($docs) {
            Notification::createMany($docs);
        }
    }

    public static function forUser(string $userId, int $limit = 20, bool $unreadOnly = false): array
    {
        $filter = ['userId' => $userId];
        if ($unreadOnly) {
            $filter['read'] = false;
        }
        return Notification::find($filter, ['sort' => ['createdAt' => -1], 'limit' => $limit]);
    }

    public static function unreadCount(string $userId): int
    {
        return Notification::count(['userId' => $userId, 'read' => false]);
    }

    public static function markRead(string $userId, ?string $notificationId = null): void
    {
        $filter = ['userId' => $userId, 'read' => false];
        if ($notificationId) {
            $filter['_id'] = Database::objectId($notificationId);
        }
        Notification::update($filter, ['$set' => ['read' => true, 'readAt' => Database::now()]], ['multi' => true]);
    }
}
