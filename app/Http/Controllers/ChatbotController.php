<?php

namespace App\Http\Controllers;

use App\Models\ChatSession;
use App\Services\ChatbotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatbotController extends Controller
{
    public function index()
    {
        $chatHistory = ChatSession::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->take(50)
            ->get()
            ->reverse();
            
        return view('chatbot.index', compact('chatHistory'));
    }

    public function sendMessage(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000',
        ]);

        $chatbotService = new ChatbotService(Auth::user());
        $response = $chatbotService->processMessage($request->message);

        // Save chat session
        ChatSession::create([
            'user_id' => Auth::id(),
            'message' => $request->message,
            'response' => $response,
            'intent' => null,
        ]);

        return response()->json([
            'message' => $request->message,
            'response' => $response,
            'timestamp' => now()->format('h:i A'),
        ]);
    }
}