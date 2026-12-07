<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    /**
     * Send an email verification notification to the user.
     */
    public function sendVerification(): void
    {
        if (Auth::user()->hasVerifiedEmail()) {
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);

            return;
        }

        Auth::user()->sendEmailVerificationNotification();

        Session::flash('status', 'verification-link-sent');
    }

    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="es-stagger">
    <div class="es-stagger-item mb-7">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-coral-600 dark:text-coral-400">Verify</p>
        <h2 class="mt-2 font-display text-3xl font-semibold tracking-tight text-teal-950 dark:text-teal-50">Check your inbox</h2>
        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
            Thanks for signing up! Verify your email by clicking the link we sent. Didn’t get it? Resend below.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="es-stagger-item mb-5 rounded-lg border border-teal-200/60 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-900 dark:border-teal-700/40 dark:bg-teal-950/50 dark:text-teal-100">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </div>
    @endif

    <div class="es-stagger-item flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <x-ui.ripple-button type="button" variant="primary" wire:click="sendVerification" class="w-full sm:w-auto">
            {{ __('Resend Verification Email') }}
        </x-ui.ripple-button>

        <button
            wire:click="logout"
            type="button"
            class="text-sm font-semibold text-slate-600 transition hover:text-coral-600 dark:text-slate-300 dark:hover:text-coral-400"
        >
            {{ __('Log Out') }}
        </button>
    </div>
</div>
