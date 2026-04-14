<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\RfidAttendanceLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RfidAttendanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:granted,denied'],
            'date' => ['nullable', 'date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $query = RfidAttendanceLog::query()
            ->with('member')
            ->latest('scanned_at');

        if (! empty($validated['search'])) {
            $term = (string) $validated['search'];
            $query->where(function ($builder) use ($term): void {
                $builder
                    ->where('rfid_tag', 'like', '%'.$term.'%')
                    ->orWhere('device_id', 'like', '%'.$term.'%')
                    ->orWhereHas('member', function ($memberQuery) use ($term): void {
                        $memberQuery
                            ->where('name', 'like', '%'.$term.'%')
                            ->orWhere('email', 'like', '%'.$term.'%');
                    });
            });
        }

        if (! empty($validated['status'])) {
            $query->where('access_status', $validated['status']);
        }

        if (! empty($validated['date'])) {
            $query->whereDate('scanned_at', $validated['date']);
        }

        $limit = (int) ($validated['limit'] ?? 50);

        return response()->json([
            'data' => $query->limit($limit)->get(),
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = ! empty($validated['from']) ? $validated['from'] : now()->toDateString();
        $to = ! empty($validated['to']) ? $validated['to'] : now()->toDateString();

        $baseQuery = RfidAttendanceLog::query()
            ->whereDate('scanned_at', '>=', $from)
            ->whereDate('scanned_at', '<=', $to);

        $totalScans = (clone $baseQuery)->count();
        $grantedScans = (clone $baseQuery)->where('access_status', 'granted')->count();
        $deniedScans = (clone $baseQuery)->where('access_status', 'denied')->count();

        return response()->json([
            'data' => [
                'from' => $from,
                'to' => $to,
                'total_scans' => $totalScans,
                'granted_scans' => $grantedScans,
                'denied_scans' => $deniedScans,
                'unique_members' => (clone $baseQuery)->whereNotNull('member_id')->distinct('member_id')->count('member_id'),
            ],
        ]);
    }
}
