<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\Member;
use App\Models\MemberRetentionPing;
use App\Notifications\WeMissYouNotification;
use App\Services\MemberRetentionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('layouts.app')]
#[Title('AI Retention | GymFlow Admin')]
class RetentionIndex extends Component
{
    use AuthorizesDashboardPermissions;

    public string $search = '';

    public int $minimumInactiveDays = 14;

    public string $riskFilter = 'All';

    public int $cooldownDays = 7;

    public function updatedSearch(): void
    {
        $this->search = trim($this->search);
    }

    public function sendReminder(int $memberId): void
    {
        $this->authorizeDashboardPermission('retention.send');

        $member = Member::query()
            ->with('latestRetentionPing')
            ->withMax('rfidAttendanceLogs', 'scanned_at')
            ->findOrFail($memberId);

        $result = $this->dispatchReminder($member);

        if ($result === 'sent') {
            session()->flash('success', 'We Miss You message sent to '.$member->name.'.');

            return;
        }

        if ($result === 'cooldown') {
            session()->flash('error', 'Reminder skipped for '.$member->name.' because cooldown is active.');

            return;
        }

        session()->flash('error', 'Unable to send reminder to '.$member->name.'.');
    }

    public function sendBulk(): void
    {
        $this->authorizeDashboardPermission('retention.send');

        $insights = app(MemberRetentionService::class)
            ->collectInactiveMembers($this->minimumInactiveDays, $this->search, 30);

        if ($this->riskFilter !== 'All') {
            $insights = $insights->where('risk_label', $this->riskFilter)->values();
        }

        $sent = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($insights as $insight) {
            /** @var Member $member */
            $member = $insight['member'];

            $result = $this->dispatchReminder($member);

            if ($result === 'sent') {
                $sent++;
            } elseif ($result === 'cooldown') {
                $skipped++;
            } else {
                $failed++;
            }
        }

        session()->flash(
            'success',
            "Bulk reminder completed. sent={$sent}, skipped={$skipped}, failed={$failed}."
        );
    }

    protected function dispatchReminder(Member $member): string
    {
        $service = app(MemberRetentionService::class);
        $insight = $service->buildInsight($member);

        if ($insight['days_inactive'] < $this->minimumInactiveDays) {
            return 'cooldown';
        }

        $email = filter_var((string) $member->email, FILTER_VALIDATE_EMAIL);

        if (! is_string($email) || $email === '') {
            return 'failed';
        }

        $lastSentAt = $insight['last_sent_at'];

        if ($lastSentAt !== null && $lastSentAt->greaterThan(now()->subDays($this->cooldownDays))) {
            return 'cooldown';
        }

        try {
            Notification::route('mail', $email)->notify(
                new WeMissYouNotification(
                    $insight['message_subject'],
                    $insight['message_body'],
                    $insight['days_inactive'],
                    $insight['risk_score'],
                )
            );

            MemberRetentionPing::query()->create([
                'member_id' => $member->id,
                'created_by' => Auth::id(),
                'delivery_channel' => 'email',
                'status' => 'sent',
                'days_inactive' => $insight['days_inactive'],
                'risk_score' => $insight['risk_score'],
                'subject' => $insight['message_subject'],
                'message' => $insight['message_body'],
                'sent_at' => now(),
                'meta' => [
                    'risk_label' => $insight['risk_label'],
                ],
            ]);

            return 'sent';
        } catch (Throwable $exception) {
            MemberRetentionPing::query()->create([
                'member_id' => $member->id,
                'created_by' => Auth::id(),
                'delivery_channel' => 'email',
                'status' => 'failed',
                'days_inactive' => $insight['days_inactive'],
                'risk_score' => $insight['risk_score'],
                'subject' => $insight['message_subject'],
                'message' => $insight['message_body'],
                'meta' => [
                    'error' => $exception->getMessage(),
                ],
            ]);

            return 'failed';
        }
    }

    public function render()
    {
        $this->authorizeDashboardPermission('retention.view');

        $insights = app(MemberRetentionService::class)
            ->collectInactiveMembers($this->minimumInactiveDays, $this->search);

        $summary = [
            'total' => $insights->count(),
            'high_risk' => $insights->where('risk_label', 'High')->count(),
            'medium_risk' => $insights->where('risk_label', 'Medium')->count(),
            'low_risk' => $insights->where('risk_label', 'Low')->count(),
        ];

        if ($this->riskFilter !== 'All') {
            $insights = $insights->where('risk_label', $this->riskFilter)->values();
        }

        return view('livewire.dashboard.retention-index', [
            'insights' => $insights,
            'summary' => $summary,
        ]);
    }
}
