<?php

namespace App\Services;

use App\Models\Member;
use App\Models\Program;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MemberRetentionService
{
    protected ?string $programSuggestion = null;

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function collectInactiveMembers(int $minimumDays = 14, ?string $search = null, int $limit = 120): Collection
    {
        $minimumDays = max(1, $minimumDays);
        $limit = max(1, min($limit, 500));

        $query = Member::query()
            ->withMax('rfidAttendanceLogs', 'scanned_at')
            ->with('latestRetentionPing')
            ->orderBy('name');

        if (is_string($search) && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($builder) use ($term): void {
                $builder
                    ->where('name', 'like', '%'.$term.'%')
                    ->orWhere('email', 'like', '%'.$term.'%')
                    ->orWhere('phone', 'like', '%'.$term.'%')
                    ->orWhere('rfid_tag', 'like', '%'.$term.'%');
            });
        }

        // Pull extra rows so post-query inactivity filtering still returns enough results.
        $members = $query->limit($limit * 3)->get();

        return $members
            ->map(fn (Member $member): array => $this->buildInsight($member))
            ->filter(fn (array $insight): bool => $insight['days_inactive'] >= $minimumDays)
            ->sortByDesc('risk_score')
            ->take($limit)
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function buildInsight(Member $member): array
    {
        $lastAttendance = $this->resolveLastAttendance($member);

        $baselineDate = $lastAttendance
            ?? ($member->joined_at?->copy())
            ?? now();

        $daysInactive = (int) $baselineDate->diffInDays(now()->startOfDay());
        $riskScore = $this->calculateRiskScore($member, $daysInactive, $lastAttendance);

        $messageData = $this->generateMessage($member, $daysInactive, $riskScore, $lastAttendance);
        $lastPing = $member->latestRetentionPing;

        return [
            'member' => $member,
            'days_inactive' => $daysInactive,
            'risk_score' => $riskScore,
            'risk_label' => $this->riskLabel($riskScore),
            'last_attendance_at' => $lastAttendance,
            'last_sent_at' => $lastPing?->sent_at,
            'message_subject' => $messageData['subject'],
            'message_body' => $messageData['body'],
        ];
    }

    protected function resolveLastAttendance(Member $member): ?Carbon
    {
        $raw = $member->getAttribute('rfid_attendance_logs_max_scanned_at');

        if ($raw === null || $raw === '') {
            return null;
        }

        return Carbon::parse((string) $raw);
    }

    protected function calculateRiskScore(Member $member, int $daysInactive, ?Carbon $lastAttendance): int
    {
        $score = min(70, $daysInactive * 2);

        if ($daysInactive >= 45) {
            $score += 15;
        } elseif ($daysInactive >= 30) {
            $score += 8;
        }

        if ($lastAttendance === null) {
            $score += 6;
        }

        $status = strtolower((string) $member->status);

        if ($status === 'expiring') {
            $score += 7;
        }

        if ($status === 'expired') {
            $score += 15;
        }

        return min(100, $score);
    }

    public function riskLabel(int $riskScore): string
    {
        return match (true) {
            $riskScore >= 75 => 'High',
            $riskScore >= 45 => 'Medium',
            default => 'Low',
        };
    }

    /**
     * @return array{subject: string, body: string}
     */
    protected function generateMessage(Member $member, int $daysInactive, int $riskScore, ?Carbon $lastAttendance): array
    {
        $firstName = $this->firstName($member->name);
        $riskLabel = $this->riskLabel($riskScore);
        $lastVisitText = $lastAttendance
            ? $lastAttendance->format('M d, Y')
            : 'your initial sign-up';

        $toneLine = match ($riskLabel) {
            'High' => 'You have been away for a while, and we would love to help you restart with a plan that fits your pace.',
            'Medium' => 'A short return plan can quickly bring your routine back on track.',
            default => 'Even one session this week can keep your momentum strong.',
        };

        $programSuggestion = $this->programSuggestionText();

        $subject = "We Miss You, {$firstName} - Let us get you back in action";

        $body = "Hi {$firstName},\n\n"
            ."It has been {$daysInactive} day(s) since your last activity at GymFlow (last touchpoint: {$lastVisitText}).\n"
            ."{$toneLine}\n\n"
            ."Recommended restart: {$programSuggestion}\n"
            ."Reply to this message or contact the front desk, and we will reserve a suitable slot for you.\n\n"
            ."We are ready when you are.\n"
            ."- GymFlow Team";

        return [
            'subject' => $subject,
            'body' => $body,
        ];
    }

    protected function firstName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name));

        if (! is_array($parts) || $parts === [] || $parts[0] === '') {
            return 'there';
        }

        return $parts[0];
    }

    protected function programSuggestionText(): string
    {
        if ($this->programSuggestion !== null) {
            return $this->programSuggestion;
        }

        $programs = Program::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(2)
            ->pluck('name')
            ->values();

        $this->programSuggestion = match ($programs->count()) {
            0 => 'a light 20-minute comeback session',
            1 => (string) $programs->first(),
            default => $programs->get(0).' or '.$programs->get(1),
        };

        return $this->programSuggestion;
    }
}
