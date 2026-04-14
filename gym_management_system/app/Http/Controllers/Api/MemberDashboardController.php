<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassBooking;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberDashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user()->load('membership');

        $upcomingCount = ClassBooking::query()
            ->where('user_id', $user->id)
            ->where('status', 'booked')
            ->whereHas('classSession', fn ($query) => $query->where('starts_at', '>=', now()))
            ->count();

        $nextPayment = Payment::query()
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->orderBy('due_date')
            ->first();

        $membership = $user->membership;
        $daysLeft = $membership?->expires_at ? now()->diffInDays($membership->expires_at, false) : null;

        return response()->json([
            'data' => [
                'member_name' => $user->name,
                'plan' => $membership?->plan,
                'status' => $membership?->status,
                'expiry' => $membership?->expires_at,
                'days_left' => $daysLeft,
                'upcoming_classes_count' => $upcomingCount,
                'next_payment' => $nextPayment,
            ],
        ]);
    }
    //
}
