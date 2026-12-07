<?php

use App\Constants\LocaleConstant;
use App\Constants\RoleConstant;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);
        $locale = app()->getLocale();
        $user->forceFill([
            'email_verified_at' => \Carbon\Carbon::now('UTC'),
            'locale' => in_array($locale, LocaleConstant::LOCALES, true) ? $locale : null,
        ])->save();
        $user->assignRole(RoleConstant::ROLE_PARTICIPANT);

        event(new Registered($user));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div class="es-stagger">
    <div class="es-stagger-item mb-7">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-coral-600 dark:text-coral-400">{{ __('Register') }}</p>
        <h2 class="mt-2 font-display text-3xl font-semibold tracking-tight text-teal-950 dark:text-teal-50">{{ __('Join EventSphere') }}</h2>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">{{ __('Create your participant account in under a minute.') }}</p>
    </div>

    <x-ui.google-login-button />

    <form wire:submit="register" class="space-y-5">
        <div class="es-stagger-item">
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input wire:model="name" id="name" class="mt-1.5 block w-full" type="text" name="name" required autofocus autocomplete="name" placeholder="{{ __('Your full name') }}" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div class="es-stagger-item">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input wire:model="email" id="email" class="mt-1.5 block w-full" type="email" name="email" required autocomplete="username" placeholder="you@campus.edu" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="es-stagger-item">
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input
                wire:model="password"
                id="password"
                class="mt-1.5 block w-full"
                type="password"
                name="password"
                required
                autocomplete="new-password"
                placeholder="{{ __('Create a strong password') }}"
            />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="es-stagger-item">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input
                wire:model="password_confirmation"
                id="password_confirmation"
                class="mt-1.5 block w-full"
                type="password"
                name="password_confirmation"
                required
                autocomplete="new-password"
                placeholder="{{ __('Repeat password') }}"
            />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="es-stagger-item pt-1">
            <x-ui.ripple-button type="submit" variant="primary" class="w-full">
                {{ __('Create account') }}
                <svg class="h-4 w-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                </svg>
            </x-ui.ripple-button>
        </div>
    </form>

    <p class="es-stagger-item mt-7 text-center text-sm text-slate-600 dark:text-slate-400">
        {{ __('Already registered?') }}
        <a href="{{ route('login') }}" class="font-semibold text-teal-800 transition hover:text-coral-600 dark:text-teal-200 dark:hover:text-coral-400" wire:navigate>
            {{ __('Log in') }}
        </a>
    </p>
</div>
