<?php

namespace App\Services;

use App\Constants\AuthConstant;
use App\Constants\RoleConstant;
use App\Exceptions\GoogleAuthException;
use App\Models\User;
use App\Types\GoogleUserData;
use Carbon\Carbon;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GoogleAuthService
{
    public function isConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    public function findOrCreateUser(GoogleUserData $googleUser): User
    {
        $existingByGoogle = User::query()
            ->where('google_id', $googleUser->googleId)
            ->first();

        if ($existingByGoogle !== null) {
            $this->syncProfile($existingByGoogle, $googleUser);

            return $existingByGoogle;
        }

        $existingByEmail = User::query()
            ->where('email', $googleUser->email)
            ->first();

        if ($existingByEmail !== null) {
            $this->linkGoogleAccount($existingByEmail, $googleUser);

            return $existingByEmail;
        }

        return $this->createParticipant($googleUser);
    }

    public function ensureConfigured(): void
    {
        if ($this->isConfigured()) {
            return;
        }

        Log::warning('google_auth_not_configured');

        throw new GoogleAuthException(AuthConstant::ERROR_GOOGLE_NOT_CONFIGURED);
    }

    private function createParticipant(GoogleUserData $googleUser): User
    {
        $user = User::query()->create([
            'name' => $googleUser->name,
            'email' => $googleUser->email,
            'google_id' => $googleUser->googleId,
            'avatar_path' => $googleUser->avatarUrl,
            'password' => Str::password(32),
            'points' => 0,
        ]);

        $user->forceFill([
            'email_verified_at' => Carbon::now('UTC'),
        ])->save();

        $user->assignRole(RoleConstant::ROLE_PARTICIPANT);

        event(new Registered($user));

        Log::info('google_auth_user_created', ['user_id' => $user->id]);

        return $user;
    }

    private function linkGoogleAccount(User $user, GoogleUserData $googleUser): void
    {
        $user->forceFill([
            'google_id' => $googleUser->googleId,
            'email_verified_at' => $user->email_verified_at ?? Carbon::now('UTC'),
            'avatar_path' => $user->avatar_path ?: $googleUser->avatarUrl,
        ])->save();
    }

    private function syncProfile(User $user, GoogleUserData $googleUser): void
    {
        $updates = [];

        if ($user->email_verified_at === null) {
            $updates['email_verified_at'] = Carbon::now('UTC');
        }

        if (blank($user->avatar_path) && filled($googleUser->avatarUrl)) {
            $updates['avatar_path'] = $googleUser->avatarUrl;
        }

        if ($updates === []) {
            return;
        }

        $user->forceFill($updates)->save();
    }
}
