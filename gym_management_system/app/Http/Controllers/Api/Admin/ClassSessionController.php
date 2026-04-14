<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClassSessionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        return response()->json(ClassSession::query()->with('program')->latest('starts_at')->paginate(15));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'program_id' => ['nullable', 'exists:programs,id'],
            'title' => ['required', 'string', 'max:255'],
            'trainer' => ['nullable', 'string', 'max:120'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'string', 'max:20'],
        ]);

        $item = ClassSession::query()->create($validated);

        return response()->json(['data' => $item->load('program')], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(ClassSession $classSession): JsonResponse
    {
        return response()->json(['data' => $classSession->load('program')]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, ClassSession $classSession): JsonResponse
    {
        $validated = $request->validate([
            'program_id' => ['nullable', 'exists:programs,id'],
            'title' => ['sometimes', 'string', 'max:255'],
            'trainer' => ['nullable', 'string', 'max:120'],
            'starts_at' => ['sometimes', 'date'],
            'ends_at' => ['nullable', 'date'],
            'capacity' => ['sometimes', 'integer', 'min:1'],
            'status' => ['sometimes', 'string', 'max:20'],
        ]);

        $classSession->update($validated);

        return response()->json(['data' => $classSession->load('program')]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(ClassSession $classSession): JsonResponse
    {
        $classSession->delete();

        return response()->json(['message' => 'Class session deleted successfully.']);
    }
}
