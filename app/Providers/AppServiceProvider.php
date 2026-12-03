<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');
        Model::shouldBeStrict(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        $this->configureRateLimiting();

        // Saldo suara di header untuk pengguna yang sudah masuk.
        View::composer('components.layouts.app', function ($view) {
            $user = auth()->user();
            $view->with('navBalance', $user ? $user->voteBalance() : null);
        });
    }

    private function configureRateLimiting(): void
    {
        RateLimiter::for('otp-send', fn (Request $r) => [
            Limit::perMinute(3)->by('otp-send:'.$r->ip()),
            Limit::perHour(10)->by('otp-send-num:'.preg_replace('/\D/', '', (string) $r->input('msisdn'))),
        ]);

        RateLimiter::for('otp-verify', fn (Request $r) => Limit::perMinute(10)->by('otp-verify:'.$r->ip()));

        RateLimiter::for('vote', fn (Request $r) => Limit::perMinute(20)->by('vote:'.($r->user()?->id ?: $r->ip())));

        RateLimiter::for('checkout', fn (Request $r) => Limit::perMinute(10)->by('checkout:'.($r->user()?->id ?: $r->ip())));

        RateLimiter::for('live', fn (Request $r) => Limit::perMinute(60)->by('live:'.$r->ip()));
    }
}
