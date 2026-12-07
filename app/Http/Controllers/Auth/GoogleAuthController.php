<?php

namespace App\Http\Controllers\Auth;

use App\Constants\AuthConstant;
use App\Constants\RouteConstant;
use App\Exceptions\GoogleAuthException;
use App\Http\Controllers\Controller;
use App\Services\GoogleAuthService;
use App\Types\GoogleUserData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    public function __construct(
        private readonly GoogleAuthService $googleAuthService,
    ) {
    }

    public function redirect(): SymfonyRedirectResponse
    {
        try {
            $this->googleAuthService->ensureConfigured();
        } catch (GoogleAuthException $exception) {
            return redirect()
                ->route(RouteConstant::LOGIN)
                ->withErrors(['google' => $exception->getMessage()]);
        }

        return Socialite::driver(AuthConstant::PROVIDER_GOOGLE)
            ->scopes(['openid', 'profile', 'email'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $this->googleAuthService->ensureConfigured();
            $socialUser = Socialite::driver(AuthConstant::PROVIDER_GOOGLE)->user();
            $googleUser = $this->mapSocialUser($socialUser);
            $user = $this->googleAuthService->findOrCreateUser($googleUser);
        } catch (GoogleAuthException $exception) {
            return $this->failedRedirect($exception->getMessage());
        } catch (Throwable $exception) {
            Log::warning('google_auth_callback_failed', [
                'message' => $exception->getMessage(),
            ]);

            return $this->failedRedirect(AuthConstant::ERROR_GOOGLE_FAILED);
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route(RouteConstant::DASHBOARD, absolute: false));
    }

    private function mapSocialUser(SocialiteUser $socialUser): GoogleUserData
    {
        $googleId = trim((string) $socialUser->getId());
        $email = strtolower(trim((string) $socialUser->getEmail()));
        $name = trim((string) $socialUser->getName());
        $avatar = $socialUser->getAvatar();

        if ($googleId === '' || $email === '') {
            throw new GoogleAuthException(AuthConstant::ERROR_GOOGLE_NO_EMAIL);
        }

        if ($name === '') {
            $name = strstr($email, '@', true) ?: $email;
        }

        return new GoogleUserData(
            googleId: $googleId,
            email: $email,
            name: $name,
            avatarUrl: filled($avatar) ? (string) $avatar : null,
        );
    }

    private function failedRedirect(string $message): RedirectResponse
    {
        return redirect()
            ->route(RouteConstant::LOGIN)
            ->withErrors(['google' => $message]);
    }
}
