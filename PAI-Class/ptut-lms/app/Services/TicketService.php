<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Ticket;
use App\Models\User;

class TicketService
{
    /**
     * Create a support ticket. "forwardTo" accepts a user id (teacher/admin).
     */
    public static function create(array $data, ?array $authUser = null): array
    {
        $ticket = [
            'userId' => $data['userId'] ?? ($authUser['id'] ?? null),
            'userRole' => $data['userRole'] ?? ($authUser['role'] ?? null),
            'category' => $data['category'] ?? 'general',
            'title' => trim($data['title'] ?? 'Support Request'),
            'description' => trim($data['description'] ?? ''),
            'priority' => $data['priority'] ?? 'medium',
            'status' => 'open',
            'source' => $data['source'] ?? 'user',
            'aiContext' => $data['aiContext'] ?? null,
            'assignedTo' => $data['assignedTo'] ?? null,
            'messages' => [],
            'resolvedAt' => null,
            'createdAt' => Database::now(),
            'updatedAt' => Database::now(),
        ];

        $id = Ticket::create($ticket);
        $ticket['_id'] = $id;

        $assigneeName = '';
        if (!empty($ticket['assignedTo'])) {
            $assignee = User::findById($ticket['assignedTo']);
            $assigneeName = $assignee['profile']['fullName'] ?? '';
        }

        NotificationService::createMany(
            self::adminIds(),
            'ticket',
            'New support ticket',
            ($ticket['userRole'] ?? 'User') . ' opened a ticket: "' . $ticket['title'] . '"' . ($assigneeName ? " (assigned to $assigneeName)" : ''),
            ['ticketId' => $id]
        );

        if (!empty($ticket['assignedTo'])) {
            NotificationService::create(
                $ticket['assignedTo'],
                'ticket',
                'Ticket assigned to you',
                'You have been assigned ticket "' . $ticket['title'] . '".',
                ['ticketId' => $id]
            );
        }

        return normalize($ticket);
    }

    public static function addMessage(string $ticketId, string $userId, string $message, string $role = 'user'): void
    {
        $db = Database::instance();
        $msg = [
            'userId' => $userId,
            'role' => $role,
            'message' => $message,
            'createdAt' => Database::now(),
        ];
        $db->update('tickets', ['_id' => Database::objectId($ticketId)], ['$push' => ['messages' => $msg]]);
    }

    public static function adminIds(): array
    {
        $admins = User::find(['role' => 'admin', 'status' => 'active']);
        return array_map(fn($u) => $u['_id'], $admins);
    }

    public static function teacherIds(array $departmentIds = []): array
    {
        $filter = ['role' => 'teacher', 'status' => 'active'];
        if ($departmentIds) {
            $filter['departmentId'] = ['$in' => $departmentIds];
        }
        $teachers = User::find($filter);
        return array_map(fn($u) => $u['_id'], $teachers);
    }

    /**
     * Find the best teacher to forward a student ticket to, based on department / course.
     */
    public static function relevantTeacher(array $student): ?array
    {
        $deptId = $student['departmentId'] ?? null;
        $filter = ['role' => 'teacher', 'status' => 'active'];
        if ($deptId) {
            $filter['departmentId'] = $deptId;
        }
        return User::findOne($filter, ['sort' => ['lastLoginAt' => -1]]);
    }
}
