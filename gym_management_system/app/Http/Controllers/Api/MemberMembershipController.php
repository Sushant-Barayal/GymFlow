<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberMembershipController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->membership,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function upsert(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', 'max:30'],
            'status' => ['required', 'string', 'max:30'],
            'started_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'auto_renew' => ['boolean'],
        ]);

        $membership = $request->user()->membership()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $validated,
        );

        return response()->json([
            'message' => 'Membership saved successfully.',
            'data' => $membership,
        ]);
    }
}
