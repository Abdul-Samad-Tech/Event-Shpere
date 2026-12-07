<?php

namespace App\Providers;

use App\Contracts\AiProvider;
use App\Models\Event;
use App\Models\EventSession;
use App\Observers\EventObserver;
use App\Observers\EventSessionObserver;
use App\Http\Responses\FilamentLogoutResponse;
use App\Services\Ai\HttpAiProvider;
use App\Services\Ai\LocalAiProvider;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AiProvider::class, function (): AiProvider {
            $key = config('services.ai.key');

            if (! is_string($key) || $key === '') {
                return new LocalAiProvider;
            }

            return new HttpAiProvider(
                $key,
                (string) config('services.ai.url'),
                (string) config('services.ai.model'),
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->app->bind(LogoutResponseContract::class, FilamentLogoutResponse::class);
        EventSession::observe(EventSessionObserver::class);
        Event::observe(EventObserver::class);
    }
}
