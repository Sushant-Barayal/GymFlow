<div class="space-y-5">
    @if (session('success'))
        <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('success') }}</div>
    @endif

    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-100">Settings</h1>
        <p class="mt-1 text-sm text-slate-400">Configure platform-wide admin preferences for GymFlow.</p>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Members</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $systemStats['members'] }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Staff</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $systemStats['staff'] }}</p></div>
        <div class="gf-panel p-4"><p class="text-sm text-slate-400">Payments</p><p class="mt-2 text-3xl font-bold text-slate-50">{{ $systemStats['payments'] }}</p></div>
    </div>

    @if (auth()->user()?->hasPermission('roles.list'))
        <div class="gf-panel p-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-semibold text-slate-100">Access Control</p>
                    <p class="mt-1 text-sm text-slate-400">Manage role based permissions using module-action matrix.</p>
                </div>
                <a href="{{ route('dashboard.roles.index') }}" wire:navigate class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">Manage Roles</a>
            </div>
        </div>
    @endif

    <form wire:submit="saveSettings" class="gf-panel p-4">
        <div class="grid gap-3 md:grid-cols-2">
            <div>
                <label for="setting-gym-name" class="mb-1 block text-sm font-medium text-slate-300">Gym Name</label>
                <input id="setting-gym-name" wire:model="gym_name" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                <x-input-error :messages="$errors->get('gym_name')" class="mt-1" />
            </div>
            <div>
                <label for="setting-support-email" class="mb-1 block text-sm font-medium text-slate-300">Support Email</label>
                <input id="setting-support-email" wire:model="support_email" type="email" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                <x-input-error :messages="$errors->get('support_email')" class="mt-1" />
            </div>
            <div>
                <label for="setting-support-phone" class="mb-1 block text-sm font-medium text-slate-300">Support Phone</label>
                <input id="setting-support-phone" wire:model="support_phone" type="text" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                <x-input-error :messages="$errors->get('support_phone')" class="mt-1" />
            </div>
            <div>
                <label for="setting-timezone" class="mb-1 block text-sm font-medium text-slate-300">Timezone</label>
                <select id="setting-timezone" wire:model="timezone" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    @foreach ($timezoneOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('timezone')" class="mt-1" />
            </div>
            <div>
                <label for="setting-currency" class="mb-1 block text-sm font-medium text-slate-300">Currency</label>
                <select id="setting-currency" wire:model="currency" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                    @foreach ($currencyOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('currency')" class="mt-1" />
            </div>
            <div>
                <label for="setting-threshold" class="mb-1 block text-sm font-medium text-slate-300">Low Membership Alert Threshold</label>
                <input id="setting-threshold" wire:model="low_membership_threshold" type="number" min="1" class="w-full rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-100">
                <x-input-error :messages="$errors->get('low_membership_threshold')" class="mt-1" />
            </div>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <label class="flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200">
                <input type="checkbox" wire:model="email_notifications" class="rounded border-slate-600 bg-slate-800 text-cyan-500 focus:ring-cyan-500">
                Enable Email Notifications
            </label>
            <label class="flex items-center gap-2 rounded-lg border border-slate-700 bg-slate-900 px-3 py-2 text-sm text-slate-200">
                <input type="checkbox" wire:model="weekly_digest" class="rounded border-slate-600 bg-slate-800 text-cyan-500 focus:ring-cyan-500">
                Send Weekly Admin Digest
            </label>
        </div>

        <div class="mt-4">
            <button type="submit" class="rounded-xl bg-cyan-600 px-4 py-2 text-sm font-semibold text-white hover:bg-cyan-500">Save Settings</button>
        </div>
    </form>
</div>
