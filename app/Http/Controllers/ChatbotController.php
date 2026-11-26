<?php

namespace App\Http\Controllers;

use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * FR-13: endpoint for the chat widget that opens over any page.
 */
class ChatbotController extends Controller
{
    public function message(Request $request, ChatbotService $chatbot): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:500']]);

        return response()->json($chatbot->handle($data['message'], $request->user()));
    }
}
