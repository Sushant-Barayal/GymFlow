<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\RfidAttendanceLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RfidAttendanceController extends Controller
{
    public function scan(Request $request): JsonResponse
    {
        if (! $this->isDeviceAuthorized($request)) {
            return response()->json([
                'message' => 'Unauthorized RFID device request.',
            ], 401);
        }

        $validated = $request->validate([
            'rfid_tag' => ['required', 'string', 'max:80'],
            'device_id' => ['nullable', 'string', 'max:120'],
            'scanned_at' => ['nullable', 'date'],
        ]);

        $rfidTag = trim((string) $validated['rfid_tag']);

        $member = Member::query()
            ->where('rfid_tag', $rfidTag)
            ->first();

        $isGranted = $member !== null && strcasecmp((string) $member->status, 'Active') === 0;
        $denialReason = null;
        $message = 'Access granted. Attendance recorded successfully.';

        if (! $member) {
            $denialReason = 'unknown_tag';
            $message = 'RFID tag is not assigned to any member.';
        } elseif (! $isGranted) {
            $denialReason = 'membership_inactive';
            $message = 'Member membership is not active.';
        }

        $log = RfidAttendanceLog::query()->create([
            'member_id' => $member?->id,
            'rfid_tag' => $rfidTag,
            'access_status' => $isGranted ? 'granted' : 'denied',
            'denial_reason' => $denialReason,
            'device_id' => $validated['device_id'] ?? null,
            'source_ip' => (string) $request->ip(),
            'scanned_at' => $validated['scanned_at'] ?? now(),
            'meta' => [
                'user_agent' => (string) $request->userAgent(),
            ],
        ]);

        return response()->json([
            'message' => $message,
            'data' => [
                'granted' => $isGranted,
                'log' => $log,
                'member' => $member ? [
                    'id' => $member->id,
                    'name' => $member->name,
                    'status' => $member->status,
                    'plan' => $member->plan,
                ] : null,
            ],
        ]);
    }

    protected function isDeviceAuthorized(Request $request): bool
    {
        $configuredKey = trim((string) config('services.rfid.device_key', ''));

        if ($configuredKey === '') {
            return true;
        }

        $incomingKey = trim((string) ($request->header('X-Device-Key') ?? $request->input('device_key', '')));

        return $incomingKey !== '' && hash_equals($configuredKey, $incomingKey);
    }
}
