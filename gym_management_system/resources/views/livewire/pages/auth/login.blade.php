<?php

use App\Livewire\Forms\LoginForm;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public LoginForm $form;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->form->authenticate();

        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if ($errors->has('form.email'))
        <div class="mb-4 rounded-xl border border-rose-500/30 bg-rose-500/10 p-3 text-sm text-rose-200">
            {{ $errors->first('form.email') }}
        </div>
    @endif

    <form wire:submit="login" class="space-y-4">
        <div>
            <label for="email" class="mb-1 block text-sm font-semibold text-slate-200">Email</label>
            <div class="flex items-center gap-2 rounded-xl border border-slate-700 bg-slate-900/70 px-3">
                <span class="text-slate-500">@</span>
                <input
                    wire:model="form.email"
                    id="email"
                    type="email"
                    name="email"
                    required
                    autofocus
                    autocomplete="username"
                    class="h-11 w-full border-none bg-transparent px-0 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:ring-0"
                    placeholder="admin@gymflow.com"
                >
            </div>
            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-semibold text-slate-200">Password</label>
            <div class="flex items-center gap-2 rounded-xl border border-slate-700 bg-slate-900/70 px-3">
                <span class="text-slate-500">*</span>
                <input
                    wire:model="form.password"
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    class="h-11 w-full border-none bg-transparent px-0 text-sm text-slate-100 placeholder:text-slate-500 focus:outline-none focus:ring-0"
                    placeholder="Enter your password"
                >
            </div>
            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <label for="remember" class="inline-flex items-center gap-2">
            <input wire:model="form.remember" id="remember" type="checkbox" name="remember" class="rounded border-slate-700 bg-slate-900 text-cyan-500 focus:ring-cyan-500">
            <span class="text-sm text-slate-300">Remember me</span>
        </label>

        <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-xl bg-cyan-600 text-sm font-semibold text-white transition hover:bg-cyan-500 focus:outline-none focus:ring-2 focus:ring-cyan-400 focus:ring-offset-2 focus:ring-offset-slate-900" wire:loading.attr="disabled">
            <span wire:loading.remove wire:target="login">Sign In</span>
            <span wire:loading wire:target="login">Signing in...</span>
        </button>

        @if (Route::has('password.request'))
            <a class="block text-center text-sm text-slate-400 hover:text-slate-200" href="{{ route('password.request') }}" wire:navigate>
                Forgot your password?
            </a>
        @endif
    </form>
</div>
