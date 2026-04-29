<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

use App\Models\Chat;

class ChatController extends Controller
{
    private string $apiKey;
    private string $baseUrl;
    private string $model;

    public function __construct()
    {
        $this->apiKey  = config('services.llm.api_key', '');
        $this->baseUrl = config('services.llm.base_url', 'https://api.openai.com/v1');
        $this->model   = config('services.llm.model', 'gpt-4o-mini');
    }

    /**
     * Return model name for the frontend.
     */
    public function model()
    {
        return response()->json(['model' => $this->model]);
    }

    /**
     * Handle chat message and return LLM response.
     */
    public function send(Request $request)
    {
        $request->validate([
            'message'         => 'required|string|max:4000',
            'history'         => 'nullable|array',
            'history.*.role'  => 'in:user,assistant',
            'history.*.content' => 'string|max:8000',
        ]);

        if (empty($this->apiKey)) {
            return response()->json([
                'error' => 'LLM_API_KEY belum dikonfigurasi. Tambahkan LLM_API_KEY di file .env'
            ], 503);
        }

        // Build messages array with history for context
        $messages = [
            ['role' => 'system', 'content' => 'You are a helpful assistant. Answer concisely in the same language as the user.']
        ];

        // Add conversation history (max 10 turns)
        if ($request->history) {
            foreach (array_slice($request->history, -10) as $h) {
                if (in_array($h['role'] ?? '', ['user', 'assistant'])) {
                    $messages[] = ['role' => $h['role'], 'content' => $h['content']];
                }
            }
        }

        // Add current message
        $messages[] = ['role' => 'user', 'content' => $request->message];

        // Save user message to database
        \App\Models\Chat::create([
            'user_id' => $request->user()->id,
            'role' => 'user',
            'content' => $request->message,
            'status' => 'sent',
        ]);

        print("bisa ke insert kan ? ");

        try {
            $response = Http::withToken($this->apiKey)
                ->timeout(30)
                ->post("{$this->baseUrl}/chat/completions", [
                    'model'       => $this->model,
                    'messages'    => $messages,
                    'max_tokens'  => 1024,
                    'temperature' => 0.7,
                ]);

            if ($response->failed()) {
                $error = $response->json('error.message') ?? 'API request failed';
                return response()->json(['error' => $error], $response->status());
            }

            $reply = $response->json('choices.0.message.content') ?? '';

            return response()->json([
                'message' => trim($reply),
                'model'   => $response->json('model') ?? $this->model,
            ]);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return response()->json(['error' => 'Koneksi ke LLM gagal: ' . $e->getMessage()], 504);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Terjadi kesalahan: ' . $e->getMessage()], 500);
        }
    }

    public function clearChat()
    {
        Chat::where('user_id', Auth::id())->delete();

        return response()->json([
            'success' => true,
        ]);
    }

    public function getChatHistory(Request $request)
    {
        $history = Chat::where('user_id', Auth::id())->get();

        return response()->json([
            'history' => $history,
        ]);
    }
}

