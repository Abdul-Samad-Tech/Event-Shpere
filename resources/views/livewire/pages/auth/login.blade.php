<?php

use App\Constants\RoleConstant;
use App\Livewire\Forms\LoginForm;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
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

    /**
     * Sign in as one of the seeded demo roles and open that role's panel.
     */
    public function loginAsDemo(string $role): void
    {
        $email = $this->demoAccounts()[$role]['email'] ?? null;
        $user = is_string($email)
            ? User::query()->where('email', $email)->first()
            : null;

        if (! $user instanceof User || ! $user->hasRole($role)) {
            throw ValidationException::withMessages([
                'demo' => 'That demo account is not available. Seed the demo users and try again.',
            ]);
        }

        Auth::login($user);
        Session::regenerate();

        $this->redirect(route('dashboard', absolute: false), navigate: false);
    }

    /**
     * @return array<string, array{label: string, email: string, panel: string, detail: string, mark: string}>
     */
    public function demoAccounts(): array
    {
        return [
            RoleConstant::ROLE_ADMIN => [
                'label' => 'Admin',
                'email' => 'admin@eventsphere.test',
                'panel' => 'Admin panel',
                'detail' => 'Campus control, users, and approvals',
                'mark' => 'A',
            ],
            RoleConstant::ROLE_ORGANIZER => [
                'label' => 'Organizer',
                'email' => 'organizer@eventsphere.test',
                'panel' => 'Organizer panel',
                'detail' => 'Events, check-ins, and live seats',
                'mark' => 'O',
            ],
            RoleConstant::ROLE_PARTICIPANT => [
                'label' => 'Participant',
                'email' => 'participant@eventsphere.test',
                'panel' => 'Participant panel',
                'detail' => 'Register, attend, and earn rewards',
                'mark' => 'P',
            ],
        ];
    }
}; ?>

<div class="es-signin-card">
    <p class="es-signin-kicker">Welcome back</p>
    <h2 class="es-signin-title">Welcome <em>Back</em></h2>

    <p class="es-role-label">Open a role</p>
    @error('demo')
        <p class="mb-2 text-sm font-medium text-coral-600">{{ $message }}</p>
    @enderror
    <div class="es-role-grid">
        @foreach ($this->demoAccounts() as $role => $account)
            <button
                type="button"
                wire:click="loginAsDemo('{{ $role }}')"
                wire:loading.attr="disabled"
                wire:target="loginAsDemo('{{ $role }}')"
                class="es-role-pill"
            >
                <span wire:loading.remove wire:target="loginAsDemo('{{ $role }}')">{{ $account['label'] }}</span>
                <span wire:loading wire:target="loginAsDemo('{{ $role }}')">…</span>
            </button>
        @endforeach
    </div>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form wire:submit="login">
        <div class="es-line-field">
            <x-input-label for="email" :value="__('Email')" />
            <div class="es-line-control">
                <x-text-input wire:model="form.email" id="email" type="email" name="email" required autofocus autocomplete="username" placeholder="you@campus.edu" />
                <span class="es-line-icon" aria-hidden="true">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                    </svg>
                </span>
            </div>
            <x-input-error :messages="$errors->get('form.email')" class="mt-2" />
        </div>

        <div class="es-line-field" x-data="{ show: false }">
            <x-input-label for="password" :value="__('Password')" />
            <div class="es-line-control">
                <x-text-input
                    wire:model="form.password"
                    id="password"
                    type="password"
                    x-bind:type="show ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••"
                />
                <button type="button" class="es-line-icon" @click="show = !show" :aria-label="show ? 'Hide password' : 'Show password'">
                    <svg x-show="!show" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <svg x-show="show" x-cloak class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/>
                    </svg>
                </button>
            </div>
            <x-input-error :messages="$errors->get('form.password')" class="mt-2" />
        </div>

        <div class="es-signin-row">
            <label for="remember" class="inline-flex cursor-pointer items-center gap-2">
                <input wire:model="form.remember" id="remember" type="checkbox" name="remember">
                <span>{{ __('Remember me') }}</span>
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" wire:navigate>{{ __('Forgot password?') }}</a>
            @endif
        </div>

        <button type="submit" class="es-signin-submit" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">{{ __('Sign in') }}</span>
            <span wire:loading wire:target="login">{{ __('Signing in…') }}</span>
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
            </svg>
        </button>
    </form>

    <div class="es-or"><span>Or continue with</span></div>
    <x-ui.google-login-button variant="pill" />

    @if (Route::has(\App\Constants\RouteConstant::REGISTER))
        <p class="es-signin-foot">
            New here?
            <a href="{{ route(\App\Constants\RouteConstant::REGISTER) }}" wire:navigate>Create an account</a>
        </p>
    @endif
</div>
