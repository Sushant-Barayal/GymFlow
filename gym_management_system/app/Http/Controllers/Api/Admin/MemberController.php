<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Member::query();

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
            'email' => ['required', 'email', 'max:255', 'unique:members,email'],
            'phone' => ['required', 'string', 'max:30'],
            'rfid_tag' => ['nullable', 'string', 'max:80', 'unique:members,rfid_tag'],
            'plan' => ['required', 'string', 'max:30'],
            'status' => ['required', 'string', 'max:30'],
            'joined_at' => ['required', 'date'],
        ]);

        $member = Member::query()->create($validated);

        return response()->json(['data' => $member], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Member $member): JsonResponse
    {
        return response()->json(['data' => $member]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Member $member): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', 'unique:members,email,'.$member->id],
            'phone' => ['sometimes', 'string', 'max:30'],
            'rfid_tag' => ['nullable', 'string', 'max:80', 'unique:members,rfid_tag,'.$member->id],
            'plan' => ['sometimes', 'string', 'max:30'],
            'status' => ['sometimes', 'string', 'max:30'],
            'joined_at' => ['sometimes', 'date'],
        ]);

        $member->update($validated);

        return response()->json(['data' => $member]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Member $member): JsonResponse
    {
        $member->delete();

        return response()->json(['message' => 'Member deleted successfully.']);
    }
}
