<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Models\Chat;
use App\Models\Course;
use App\Models\Message;
use App\Models\User;
use App\Services\NotificationService;

class ChatController
{
    private function partner(mixed $partner, ?string $partnerId = null): ?array
    {
        $id = is_string($partner) ? $partner : ($partnerId ?? ($partner['_id'] ?? null));
        if (!$id) {
            return null;
        }
        $p = is_array($partner) ? $partner : User::findById((string)$id);
        if (!$p) {
            return null;
        }
        return [
            'id' => (string)$p['_id'],
            'fullName' => $p['profile']['fullName'] ?? ($p['name'] ?? 'User'),
            'avatar' => $p['profile']['avatar'] ?? '',
            'role' => $p['role'] ?? '',
            'designation' => $p['designation'] ?? '',
            'online' => $this->isOnline($p),
        ];
    }

    private function isOnline(array $user): bool
    {
        $last = $user['lastSeenAt'] ?? null;
        if (!$last) {
            return false;
        }
        $ts = $last instanceof \DateTimeInterface ? $last->getTimestamp() : (is_numeric($last) ? (int)$last / 1000 : strtotime((string)$last));
        return (time() - $ts) < 120;
    }

    public function touchSeen(): void
    {
        Database::instance()->updateById('users', Auth::id(), ['$set' => ['lastSeenAt' => Database::now()]]);
    }

    /**
     * Get or create a 1:1 conversation between the current user and a partner.
     */
    public function openConversation(Request $request, array $params): void
    {
        $partnerId = $params['id'];
        $me = Auth::id();
        if ($partnerId === $me) {
            Response::error('You cannot message yourself.', 422);
            return;
        }
        $partner = User::findById($partnerId);
        if (!$partner) {
            Response::notFound('User not found.');
            return;
        }

        // Validate relationship
        if ($this->relationshipAllowed($me, Auth::role(), $partnerId, $partner['role'])) {
            $db = Database::instance();
            $chat = $db->findOne('chats', ['participants' => ['$all' => [$me, $partnerId]]]);
            if (!$chat) {
                $chatId = $db->insert('chats', [
                    'participants' => [$me, $partnerId],
                    'type' => 'direct',
                    'lastMessage' => '',
                    'lastMessageAt' => Database::now(),
                    'createdBy' => $me,
                ]);
                $chat = $db->findById('chats', $chatId);
            }
            $messages = $this->fetchMessages($chat['_id'], $me);
            Response::success([
                'chat' => $chat,
                'partner' => $this->partner($partner, $partnerId),
                'messages' => $messages,
            ]);
            return;
        }
        Response::forbidden('You cannot message this user.');
    }

    private function relationshipAllowed(string $me, string $myRole, string $partnerId, string $partnerRole): bool
    {
        if ($me === $partnerId) {
            return false;
        }
        return true;
    }

    public function listConversations(Request $request): void
    {
        $db = Database::instance();
        $chats = $db->find('chats', ['participants' => Auth::id()], ['sort' => ['lastMessageAt' => -1]]);
        $out = [];
        foreach ($chats as $chat) {
            $partnerId = null;
            foreach ($chat['participants'] as $p) {
                if ($p !== Auth::id()) {
                    $partnerId = $p;
                }
            }
            $unread = $db->count('messages', ['chatId' => $chat['_id'], 'readBy' => ['$ne' => Auth::id()], 'senderId' => ['$ne' => Auth::id()]]);
            $out[] = [
                'chat' => $chat,
                'partner' => $this->partner(User::findById($partnerId ?? ''), $partnerId),
                'unread' => $unread,
                'lastMessage' => $chat['lastMessage'] ?? '',
                'lastMessageAt' => $chat['lastMessageAt'],
            ];
        }
        Response::success($out);
    }

    public function messages(Request $request, array $params): void
    {
        $chat = Chat::findById($params['id']);
        if (!$chat || !in_array(Auth::id(), $chat['participants'] ?? [], true)) {
            Response::forbidden('You are not part of this conversation.');
        }
        $this->markChatRead($params['id'], Auth::id());
        Response::success($this->fetchMessages($params['id'], Auth::id()));
    }

    public function send(Request $request, array $params): void
    {
        $chat = Chat::findById($params['id']);
        if (!$chat || !in_array(Auth::id(), $chat['participants'] ?? [], true)) {
            Response::forbidden('You are not part of this conversation.');
        }
        $text = trim((string)$request->input('text', ''));
        $files = $request->files('files');
        if ($text === '' && !$files) {
            Response::error('Message cannot be empty.', 422);
        }

        $uploaded = [];
        if ($files) {
            $res = \App\Core\Uploader::handleMany($files, 'chat/' . date('Y/m'));
            if (!$res['ok']) {
                Response::error($res['error'], 422);
            }
            $uploaded = $res['files'];
        }

        $db = Database::instance();
        $id = Message::create([
            'chatId' => $params['id'],
            'senderId' => Auth::id(),
            'text' => $text,
            'files' => $uploaded,
            'readBy' => [Auth::id()],
            'type' => $uploaded ? 'mixed' : 'text',
        ]);
        $db->updateById('chats', $params['id'], ['$set' => [
            'lastMessage' => $text !== '' ? mb_substr($text, 0, 80) : '📎 Attachment',
            'lastMessageAt' => Database::now(),
            'lastSenderId' => Auth::id(),
        ]]);

        // Notify partner
        foreach ($chat['participants'] as $p) {
            if ($p !== Auth::id()) {
                NotificationService::create($p, 'message', 'New message', (Auth::user()['fullName'] ?? 'User') . ': ' . mb_substr($text !== '' ? $text : 'Sent an attachment', 0, 100), ['chatId' => $params['id']]);
            }
        }

        $msg = $db->findById('messages', $id);
        $msg['me'] = true;
        Response::success($msg, 'Message sent.');
    }

    public function markRead(Request $request, array $params): void
    {
        $chat = Chat::findById($params['id']);
        if (!$chat || !in_array(Auth::id(), $chat['participants'] ?? [], true)) {
            Response::forbidden();
        }
        $this->markChatRead($params['id'], Auth::id());
        Response::success(null, 'Marked as read.');
    }

    public function poll(Request $request): void
    {
        $db = Database::instance();
        $after = (int)$request->query('after', 0);
        $chats = $db->find('chats', ['participants' => Auth::id()]);
        $unreadTotal = 0;
        $newMessages = [];
        foreach ($chats as $chat) {
            $unreadTotal += $db->count('messages', ['chatId' => $chat['_id'], 'readBy' => ['$ne' => Auth::id()], 'senderId' => ['$ne' => Auth::id()]]);
            if ($after > 0) {
                $msgs = $db->find('messages', [
                    'chatId' => $chat['_id'],
                    'createdAt' => ['$gte' => new \MongoDB\BSON\UTCDateTime($after * 1000)],
                    'senderId' => ['$ne' => Auth::id()],
                ], ['sort' => ['createdAt' => 1], 'limit' => 20]);
                foreach ($msgs as $m) {
                    $newMessages[] = ['chatId' => $chat['_id'], 'message' => $m];
                }
            }
        }
        Response::success([
            'unread' => $unreadTotal,
            'newMessages' => $newMessages,
            'unreadNotifications' => NotificationService::unreadCount(Auth::id()),
            'serverTime' => time(),
        ]);
    }

    private function fetchMessages(string $chatId, string $me): array
    {
        $messages = Message::find(['chatId' => $chatId], ['sort' => ['createdAt' => 1]]);
        foreach ($messages as &$m) {
            $m['me'] = $m['senderId'] === $me;
            $m['readByMe'] = in_array($me, $m['readBy'] ?? [], true);
        }
        return $messages;
    }

    private function markChatRead(string $chatId, string $me): void
    {
        Database::instance()->update('messages', [
            'chatId' => $chatId,
            'readBy' => ['$ne' => $me],
        ], ['$addToSet' => ['readBy' => $me]], ['multi' => true]);
    }
}
