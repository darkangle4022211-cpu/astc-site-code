<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Services\AIService;

class AssistantController
{
    public function chat(Request $request): void
    {
        $data = $request->only(['message']);
        $v = Validator::make($data, ['message' => 'required|max:2000']);
        if ($v->fails()) {
            Response::error('Please enter a message.', 422, $v->errors());
        }

        $ai = new AIService(Auth::user());
        $message = trim($data['message']);

        $ai->saveMessage(Auth::id(), 'user', $message);

        $history = $ai->conversationHistory(Auth::id(), 8);
        $result = $ai->respond($message, ['history' => $history]);

        $ai->saveMessage(Auth::id(), 'assistant', $result['message']);

        Response::success($result, 'OK');
    }

    public function history(Request $request): void
    {
        $ai = new AIService(Auth::user());
        Response::success($ai->conversationHistory(Auth::id(), 50));
    }

    public function clear(Request $request): void
    {
        \App\Core\Database::instance()->delete('ai_conversations', ['userId' => Auth::id()]);
        Response::success(null, 'Conversation cleared.');
    }
}
