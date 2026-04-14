<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\HelpTopic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HelpTopicController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        return response()->json(HelpTopic::query()->orderBy('title')->paginate(20));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $item = HelpTopic::query()->create($validated);

        return response()->json(['data' => $item], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(HelpTopic $helpTopic): JsonResponse
    {
        return response()->json(['data' => $helpTopic]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, HelpTopic $helpTopic): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $helpTopic->update($validated);

        return response()->json(['data' => $helpTopic]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(HelpTopic $helpTopic): JsonResponse
    {
        $helpTopic->delete();

        return response()->json(['message' => 'Help topic deleted successfully.']);
    }
}
