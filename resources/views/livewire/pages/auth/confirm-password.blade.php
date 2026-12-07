<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $password = '';

    /**
     * Confirm the current user's password.
     */
    public function confirmPassword(): void
    {
        $this->validate([
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->validate([
            'email' => Auth::user()->email,
            'password' => $this->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        session(['auth.password_confirmed_at' => time()]);

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="es-stagger">
    <div class="es-stagger-item mb-7">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-coral-600 dark:text-coral-400">Secure area</p>
        <h2 class="mt-2 font-display text-3xl font-semibold tracking-tight text-teal-950 dark:text-teal-50">Confirm password</h2>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
            This is a secure area of the application. Please confirm your password before continuing.
        </p>
    </div>

    <form wire:submit="confirmPassword" class="space-y-5">
        <div class="es-stagger-item">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input
                wire:model="password"
                id="password"
                class="mt-1.5 block w-full"
                type="password"
                name="password"
                required
                autocomplete="current-password"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="es-stagger-item pt-1">
            <x-ui.ripple-button type="submit" variant="primary" class="w-full">
                {{ __('Confirm') }}
            </x-ui.ripple-button>
        </div>
    </form>
</div>
