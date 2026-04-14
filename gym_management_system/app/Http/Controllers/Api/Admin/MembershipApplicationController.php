<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\MembershipApplication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MembershipApplicationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = MembershipApplication::query()->with('reviewer');

        if ($search = $request->query('search')) {
            $query->search((string) $search);
        }

        return response()->json($query->latest()->paginate(15));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'plan' => ['required', 'string', 'max:30'],
            'applied_at' => ['required', 'date'],
            'status' => ['required', 'string', 'max:30'],
            'note' => ['nullable', 'string'],
        ]);

        $item = MembershipApplication::query()->create($validated);

        return response()->json(['data' => $item], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(MembershipApplication $membershipApplication): JsonResponse
    {
        return response()->json(['data' => $membershipApplication->load('reviewer')]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, MembershipApplication $membershipApplication): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255'],
            'phone' => ['sometimes', 'string', 'max:30'],
            'plan' => ['sometimes', 'string', 'max:30'],
            'applied_at' => ['sometimes', 'date'],
            'status' => ['sometimes', 'string', 'max:30'],
            'note' => ['nullable', 'string'],
        ]);

        if (array_key_exists('status', $validated) && $validated['status'] !== $membershipApplication->status) {
            $validated['reviewed_by'] = $request->user()->id;
            $validated['reviewed_at'] = now();
        }

        $membershipApplication->update($validated);

        return response()->json(['data' => $membershipApplication->load('reviewer')]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(MembershipApplication $membershipApplication): JsonResponse
    {
        $membershipApplication->delete();

        return response()->json(['message' => 'Membership application deleted successfully.']);
    }
}
