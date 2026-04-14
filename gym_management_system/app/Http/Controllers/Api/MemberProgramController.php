<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Program;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberProgramController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => Program::query()
                ->where('is_active', true)
                ->with(['level', 'tags'])
                ->orderBy('name')
                ->get(),
            'meta' => [
                'membership_plan' => $request->user()->membership?->plan,
            ],
        ]);
    }
}
