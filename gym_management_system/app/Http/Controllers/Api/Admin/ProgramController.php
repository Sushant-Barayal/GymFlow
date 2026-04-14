<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProgramController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        return response()->json(
            Program::query()
                ->with(['level', 'tags'])
                ->latest()
                ->paginate(15)
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:programs,slug'],
            'level_id' => ['nullable', 'exists:program_levels,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:program_tags,id'],
            'description' => ['nullable', 'string'],
            'trainer' => ['nullable', 'string', 'max:120'],
            'schedule' => ['nullable', 'string', 'max:120'],
            'duration' => ['nullable', 'string', 'max:60'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        $item = Program::query()->create(
            collect($validated)->except('tag_ids')->all()
        );

        $item->tags()->sync($validated['tag_ids'] ?? []);

        return response()->json(['data' => $item->load(['level', 'tags'])], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Program $program): JsonResponse
    {
        return response()->json(['data' => $program->load(['level', 'tags'])]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Program $program): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'slug' => ['sometimes', 'string', 'max:255', 'unique:programs,slug,'.$program->id],
            'level_id' => ['nullable', 'exists:program_levels,id'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:program_tags,id'],
            'description' => ['nullable', 'string'],
            'trainer' => ['nullable', 'string', 'max:120'],
            'schedule' => ['nullable', 'string', 'max:120'],
            'duration' => ['nullable', 'string', 'max:60'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        $program->update(
            collect($validated)->except('tag_ids')->all()
        );

        if (array_key_exists('tag_ids', $validated)) {
            $program->tags()->sync($validated['tag_ids'] ?? []);
        }

        return response()->json(['data' => $program->load(['level', 'tags'])]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Program $program): JsonResponse
    {
        $program->delete();

        return response()->json(['message' => 'Program deleted successfully.']);
    }
}
