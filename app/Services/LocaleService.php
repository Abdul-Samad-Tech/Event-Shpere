<?php

namespace App\Services;

use App\Constants\LocaleConstant;
use App\Models\User;

class LocaleService
{
    public function resolve(?User $user, ?string $cookie): string
    {
        foreach ([$user?->locale, $cookie, config('app.locale')] as $candidate) {
            if (is_string($candidate) && in_array($candidate, LocaleConstant::LOCALES, true)) {
                return $candidate;
            }
        }

        return LocaleConstant::EN;
    }

    public function remember(string $locale, ?User $user): void
    {
        if ($user !== null) {
            $user->forceFill(['locale' => $locale])->save();
        }

        cookie()->queue(cookie(
            LocaleConstant::COOKIE,
            $locale,
            LocaleConstant::COOKIE_MINUTES,
        ));
    }

    public static function direction(): string
    {
        return in_array(app()->getLocale(), LocaleConstant::RTL, true) ? 'rtl' : 'ltr';
    }

    public static function usesUrduFont(): bool
    {
        return app()->getLocale() === LocaleConstant::UR;
    }
}
