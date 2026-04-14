<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HelpTicket;
use App\Models\HelpTopic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberHelpController extends Controller
{
    public function topics(): JsonResponse
    {
        return response()->json([
            'data' => HelpTopic::query()->where('is_active', true)->orderBy('title')->get(),
        ]);
    }

    public function indexTickets(Request $request): JsonResponse
    {
        $tickets = HelpTicket::query()
            ->where('user_id', $request->user()->id)
            ->with('helpTopic')
            ->latest()
            ->get();

        return response()->json(['data' => $tickets]);
    }

    public function storeTicket(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'help_topic_id' => ['nullable', 'exists:help_topics,id'],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
        ]);

        $ticket = HelpTicket::query()->create([
            'user_id' => $request->user()->id,
            'help_topic_id' => $validated['help_topic_id'] ?? null,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'status' => 'open',
        ]);

        return response()->json([
            'message' => 'Help ticket created successfully.',
            'data' => $ticket->load('helpTopic'),
        ], 201);
    }
    //
}
