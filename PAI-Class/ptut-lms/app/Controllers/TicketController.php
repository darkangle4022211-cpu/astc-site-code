<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Models\Ticket;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\TicketService;

class TicketController
{
    public function index(Request $request): void
    {
        $db = Database::instance();
        $role = Auth::role();
        $filter = [];

        if ($role === 'student' || $role === 'teacher') {
            $filter['userId'] = Auth::id();
        }

        $status = $request->query('status');
        if ($status && $status !== 'all') {
            $filter['status'] = $status;
        }

        $tickets = Ticket::find($filter, ['sort' => ['createdAt' => -1], 'limit' => 100]);
        if (empty($tickets)) {
            $tickets = Ticket::find($filter);
        }
        foreach ($tickets as &$t) {
            $creator = $t['userId'] ? User::findById($t['userId']) : null;
            $t['creator'] = $creator ? ['fullName' => $creator['profile']['fullName'] ?? '', 'role' => $creator['role'], 'avatar' => $creator['profile']['avatar'] ?? ''] : null;
            $assignee = $t['assignedTo'] ? User::findById($t['assignedTo']) : null;
            $t['assignee'] = $assignee ? ['fullName' => $assignee['profile']['fullName'] ?? '', 'avatar' => $assignee['profile']['avatar'] ?? ''] : null;
        }
        Response::success($tickets);
    }

    public function stats(Request $request): void
    {
        $db = Database::instance();
        Response::success([
            'open' => $db->count('tickets', ['status' => ['$in' => ['open', 'assigned', 'in_progress']]]),
            'resolved' => $db->count('tickets', ['status' => 'resolved']),
            'closed' => $db->count('tickets', ['status' => 'closed']),
            'total' => $db->count('tickets'),
        ]);
    }

    public function create(Request $request): void
    {
        $data = $request->only(['category', 'title', 'description', 'priority', 'assignedTo']);
        $v = Validator::make($data, [
            'title' => 'required|max:150',
            'description' => 'required|min:10',
            'priority' => 'required|in:low,medium,high,urgent',
        ]);
        if ($v->fails()) {
            Response::error('Please correct the highlighted fields.', 422, $v->errors());
        }

        $ticket = TicketService::create([
            'category' => $data['category'] ?? 'general',
            'title' => $data['title'],
            'description' => $data['description'],
            'priority' => $data['priority'],
            'source' => 'user',
            'assignedTo' => Auth::role() === 'admin' ? ($data['assignedTo'] ?? null) : null,
        ], Auth::user());
        Response::success($ticket, 'Ticket created.');
    }

    public function show(Request $request, array $params): void
    {
        $ticket = Ticket::findById($params['id']);
        if (!$ticket) {
            Response::notFound('Ticket not found.');
        }
        if (Auth::role() !== 'admin' && ($ticket['userId'] ?? null) !== Auth::id() && ($ticket['assignedTo'] ?? null) !== Auth::id()) {
            Response::forbidden('You do not have access to this ticket.');
        }
        $creator = $ticket['userId'] ? User::findById($ticket['userId']) : null;
        $ticket['creator'] = $creator ? ['fullName' => $creator['profile']['fullName'] ?? '', 'role' => $creator['role'], 'avatar' => $creator['profile']['avatar'] ?? ''] : null;
        Response::success($ticket);
    }

    public function assign(Request $request, array $params): void
    {
        $ticket = Ticket::findById($params['id']);
        if (!$ticket) {
            Response::notFound('Ticket not found.');
        }
        $assigneeId = $request->input('assignedTo');
        $assignee = $assigneeId ? User::findById($assigneeId) : null;
        Ticket::updateById($params['id'], ['$set' => ['assignedTo' => $assigneeId ?: null, 'status' => $assigneeId ? 'assigned' : $ticket['status']]]);
        if ($assignee) {
            NotificationService::create($assigneeId, 'ticket', 'Ticket assigned to you', 'You have been assigned ticket "' . ($ticket['title'] ?? '') . '".', ['ticketId' => $params['id']]);
        }
        Response::success(null, 'Ticket assigned.');
    }

    public function setStatus(Request $request, array $params): void
    {
        $ticket = Ticket::findById($params['id']);
        if (!$ticket) {
            Response::notFound('Ticket not found.');
        }
        $status = $request->input('status');
        if (!in_array($status, ['open', 'in_progress', 'resolved', 'closed'], true)) {
            Response::error('Invalid status.', 422);
        }
        $set = ['status' => $status];
        if ($status === 'resolved' || $status === 'closed') {
            $set['resolvedAt'] = Database::now();
        } else {
            $set['resolvedAt'] = null;
        }
        Ticket::updateById($params['id'], ['$set' => $set]);
        NotificationService::create($ticket['userId'], 'ticket', 'Ticket ' . str_replace('_', ' ', $status), 'Your ticket "' . ($ticket['title'] ?? '') . '" has been marked ' . str_replace('_', ' ', $status) . '.', ['ticketId' => $params['id']]);
        Response::success(null, 'Ticket status updated.');
    }

    public function reply(Request $request, array $params): void
    {
        $ticket = Ticket::findById($params['id']);
        if (!$ticket) {
            Response::notFound('Ticket not found.');
        }
        $message = trim((string)$request->input('message', ''));
        if ($message === '') {
            Response::error('Reply cannot be empty.', 422);
        }
        TicketService::addMessage($params['id'], Auth::id(), $message, Auth::role());

        // Notify the other party
        $notifyId = null;
        if (Auth::role() === 'admin' || ($ticket['assignedTo'] ?? null) === Auth::id()) {
            $notifyId = $ticket['userId'];
        } else {
            $notifyId = $ticket['assignedTo'] ?? TicketService::adminIds()[0] ?? null;
        }
        if ($notifyId && $notifyId !== Auth::id()) {
            NotificationService::create($notifyId, 'ticket', 'New reply on ticket', (Auth::user()['fullName'] ?? 'User') . ' replied to "' . ($ticket['title'] ?? '') . '".', ['ticketId' => $params['id']]);
        }
        Response::success(Ticket::findById($params['id']), 'Reply added.');
    }

    public function delete(Request $request, array $params): void
    {
        $ticket = Ticket::findById($params['id']);
        if (!$ticket) {
            Response::notFound('Ticket not found.');
        }
        if (Auth::role() !== 'admin' && ($ticket['userId'] ?? null) !== Auth::id()) {
            Response::forbidden();
        }
        Ticket::deleteById($params['id']);
        Response::success(null, 'Ticket deleted.');
    }
}
