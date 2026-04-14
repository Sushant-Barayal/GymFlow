<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassBooking;
use App\Models\ClassSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberClassBookingController extends Controller
{
    public function sessions(): JsonResponse
    {
        $sessions = ClassSession::query()
            ->with('program')
            ->withCount([
                'bookings as booked_slots' => fn ($query) => $query->where('status', 'booked'),
                'bookings as waitlisted_slots' => fn ($query) => $query->where('status', 'waitlisted'),
            ])
            ->where('status', 'scheduled')
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->get()
            ->map(function (ClassSession $session): array {
                $availableSlots = max(0, $session->capacity - $session->booked_slots);

                return [
                    'id' => $session->id,
                    'title' => $session->title,
                    'program' => $session->program,
                    'trainer' => $session->trainer,
                    'starts_at' => $session->starts_at,
                    'ends_at' => $session->ends_at,
                    'capacity' => $session->capacity,
                    'booked_slots' => $session->booked_slots,
                    'available_slots' => $availableSlots,
                    'waitlisted_slots' => $session->waitlisted_slots,
                    'status' => $session->status,
                ];
            });

        return response()->json(['data' => $sessions]);
    }

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');

        $query = ClassBooking::query()
            ->where('user_id', $request->user()->id)
            ->with(['classSession.program'])
            ->latest();

        if ($status === 'upcoming') {
            $query->where('status', 'booked')
                ->whereHas('classSession', fn ($builder) => $builder->where('starts_at', '>=', now()));
        } elseif (is_string($status) && $status !== '') {
            $query->where('status', $status);
        }

        return response()->json([
            'data' => $query->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'class_session_id' => ['required', 'exists:class_sessions,id'],
        ]);

        $session = ClassSession::query()->findOrFail($validated['class_session_id']);

        if ($session->status !== 'scheduled' || $session->starts_at->isPast()) {
            return response()->json([
                'message' => 'This class is not available for booking.',
            ], 422);
        }

        $existing = ClassBooking::query()
            ->where('user_id', $request->user()->id)
            ->where('class_session_id', $session->id)
            ->first();

        if ($existing && $existing->status === 'booked') {
            return response()->json([
                'message' => 'You already booked this class.',
            ], 422);
        }

        if ($existing && $existing->status === 'waitlisted') {
            return response()->json([
                'message' => 'You are already on the waitlist for this class.',
                'data' => $existing->load('classSession.program'),
            ]);
        }

        $bookedCount = $session->bookings()->where('status', 'booked')->count();

        if ($bookedCount >= $session->capacity) {
            $nextPosition = ((int) $session->bookings()
                ->where('status', 'waitlisted')
                ->max('waitlist_position')) + 1;

            $waitlistPayload = [
                'status' => 'waitlisted',
                'waitlisted_at' => now(),
                'waitlist_position' => $nextPosition,
                'booked_at' => null,
                'cancelled_at' => null,
            ];

            $booking = $existing
                ? tap($existing)->update($waitlistPayload)
                : ClassBooking::query()->create([
                    'user_id' => $request->user()->id,
                    'class_session_id' => $session->id,
                    ...$waitlistPayload,
                ]);

            return response()->json([
                'message' => 'Class is full. You have been added to the waitlist.',
                'data' => $booking->load('classSession.program'),
            ], 201);
        }

        $booking = $existing
            ? tap($existing)->update([
                'status' => 'booked',
                'booked_at' => now(),
                'waitlisted_at' => null,
                'waitlist_position' => null,
                'cancelled_at' => null,
            ])
            : ClassBooking::query()->create([
                'user_id' => $request->user()->id,
                'class_session_id' => $session->id,
                'status' => 'booked',
                'booked_at' => now(),
                'waitlisted_at' => null,
                'waitlist_position' => null,
            ]);

        return response()->json([
            'message' => 'Class booked successfully.',
            'data' => $booking->load('classSession.program'),
        ], 201);
    }

    public function destroy(Request $request, ClassBooking $booking): JsonResponse
    {
        if ($booking->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Forbidden.',
            ], 403);
        }

        if ($booking->status === 'cancelled') {
            return response()->json([
                'message' => 'Class booking is already cancelled.',
            ]);
        }

        $sessionId = (int) $booking->class_session_id;
        $wasBooked = $booking->status === 'booked';
        $wasWaitlisted = $booking->status === 'waitlisted';

        $booking->update([
            'status' => 'cancelled',
            'waitlisted_at' => null,
            'waitlist_position' => null,
            'cancelled_at' => now(),
        ]);

        $promotedBooking = null;

        if ($wasBooked) {
            $promotedBooking = $this->promoteNextWaitlistedBooking($sessionId);
        } elseif ($wasWaitlisted) {
            $this->rebalanceWaitlist($sessionId);
        }

        return response()->json([
            'message' => 'Class booking cancelled successfully.',
            'data' => [
                'promoted_booking' => $promotedBooking?->load('classSession.program'),
            ],
        ]);
    }

    protected function promoteNextWaitlistedBooking(int $classSessionId): ?ClassBooking
    {
        $nextWaitlisted = ClassBooking::query()
            ->where('class_session_id', $classSessionId)
            ->where('status', 'waitlisted')
            ->orderByRaw('case when waitlist_position is null then 1 else 0 end')
            ->orderBy('waitlist_position')
            ->orderBy('waitlisted_at')
            ->orderBy('id')
            ->first();

        /** @var ClassBooking|null $nextWaitlisted */

        if (! $nextWaitlisted) {
            return null;
        }

        $nextWaitlisted->update([
            'status' => 'booked',
            'booked_at' => now(),
            'waitlisted_at' => null,
            'waitlist_position' => null,
            'cancelled_at' => null,
        ]);

        $this->rebalanceWaitlist($classSessionId);

        return $nextWaitlisted->fresh();
    }

    protected function rebalanceWaitlist(int $classSessionId): void
    {
        $waitlisted = ClassBooking::query()
            ->where('class_session_id', $classSessionId)
            ->where('status', 'waitlisted')
            ->orderByRaw('case when waitlist_position is null then 1 else 0 end')
            ->orderBy('waitlist_position')
            ->orderBy('waitlisted_at')
            ->orderBy('id')
            ->get();

        $position = 1;

        foreach ($waitlisted as $item) {
            /** @var ClassBooking $item */

            if ((int) $item->waitlist_position !== $position) {
                $item->update([
                    'waitlist_position' => $position,
                ]);
            }

            $position++;
        }
    }
    //
}
