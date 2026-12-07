<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $email = '';

    /**
     * Send a password reset link to the provided email address.
     */
    public function sendPasswordResetLink(): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $status = Password::sendResetLink(
            $this->only('email')
        );

        if ($status != Password::RESET_LINK_SENT) {
            $this->addError('email', __($status));

            return;
        }

        $this->reset('email');

        session()->flash('status', __($status));
    }
}; ?>

<div class="es-stagger">
    <div class="es-stagger-item mb-7">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-coral-600 dark:text-coral-400">Recovery</p>
        <h2 class="mt-2 font-display text-3xl font-semibold tracking-tight text-teal-950 dark:text-teal-50">Forgot password?</h2>
        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
            Enter your email and we’ll send a secure reset link so you can choose a new password.
        </p>
    </div>

    <x-auth-session-status class="es-stagger-item mb-4" :status="session('status')" />

    <form wire:submit="sendPasswordResetLink" class="space-y-5">
        <div class="es-stagger-item">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model="email" id="email" class="mt-1.5 block w-full" type="email" name="email" required autofocus placeholder="you@campus.edu" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="es-stagger-item pt-1">
            <x-ui.ripple-button type="submit" variant="primary" class="w-full">
                {{ __('Email reset link') }}
            </x-ui.ripple-button>
        </div>
    </form>

    <p class="es-stagger-item mt-7 text-center text-sm text-slate-600 dark:text-slate-400">
        Remembered it?
        <a href="{{ route('login') }}" class="font-semibold text-teal-800 transition hover:text-coral-600 dark:text-teal-200 dark:hover:text-coral-400" wire:navigate>
            Back to log in
        </a>
    </p>
</div>
