<?php

namespace App\Livewire\Dashboard;

use App\Livewire\Concerns\AuthorizesDashboardPermissions;
use App\Models\Member;
use App\Models\Payment;
use App\Models\Staff;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Settings | GymFlow Admin')]
class SettingsIndex extends Component
{
    use AuthorizesDashboardPermissions;

    public string $gym_name = 'GymFlow';

    public string $support_email = 'support@gymflow.com';

    public string $support_phone = '+977-1-234-5678';

    public string $timezone = 'UTC';

    public string $currency = 'USD';

    public int $low_membership_threshold = 10;

    public bool $email_notifications = true;

    public bool $weekly_digest = true;

    public function mount(): void
    {
        $settings = (array) (Auth::user()?->settings ?? []);

        $this->gym_name = (string) ($settings['gym_name'] ?? $this->gym_name);
        $this->support_email = (string) ($settings['support_email'] ?? $this->support_email);
        $this->support_phone = (string) ($settings['support_phone'] ?? $this->support_phone);
        $this->timezone = (string) ($settings['timezone'] ?? $this->timezone);
        $this->currency = (string) ($settings['currency'] ?? $this->currency);
        $this->low_membership_threshold = (int) ($settings['low_membership_threshold'] ?? $this->low_membership_threshold);
        $this->email_notifications = (bool) ($settings['email_notifications'] ?? $this->email_notifications);
        $this->weekly_digest = (bool) ($settings['weekly_digest'] ?? $this->weekly_digest);
    }

    public function saveSettings(): void
    {
        $this->authorizeDashboardPermission('settings.edit');

        $validated = $this->validate([
            'gym_name' => ['required', 'string', 'max:120'],
            'support_email' => ['required', 'email', 'max:255'],
            'support_phone' => ['required', 'string', 'max:40'],
            'timezone' => ['required', 'string', 'max:80'],
            'currency' => ['required', 'string', 'size:3'],
            'low_membership_threshold' => ['required', 'integer', 'min:1', 'max:5000'],
            'email_notifications' => ['required', 'boolean'],
            'weekly_digest' => ['required', 'boolean'],
        ]);

        $user = Auth::user();

        if (! $user) {
            return;
        }

        $settings = (array) ($user->settings ?? []);

        $settings = array_merge($settings, [
            'gym_name' => $validated['gym_name'],
            'support_email' => $validated['support_email'],
            'support_phone' => $validated['support_phone'],
            'timezone' => $validated['timezone'],
            'currency' => strtoupper($validated['currency']),
            'low_membership_threshold' => $validated['low_membership_threshold'],
            'email_notifications' => $validated['email_notifications'],
            'weekly_digest' => $validated['weekly_digest'],
        ]);

        $user->forceFill([
            'settings' => $settings,
            'phone' => $validated['support_phone'],
        ])->save();

        session()->flash('success', 'Settings updated successfully.');
    }

    public function render()
    {
        return view('livewire.dashboard.settings-index', [
            'timezoneOptions' => [
                'UTC',
                'Asia/Kathmandu',
                'Asia/Kolkata',
                'Europe/London',
                'America/New_York',
            ],
            'currencyOptions' => ['USD', 'NPR', 'INR', 'EUR', 'GBP'],
            'systemStats' => [
                'members' => Member::query()->count(),
                'staff' => Staff::query()->count(),
                'payments' => Payment::query()->count(),
            ],
        ]);
    }
}
