<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        require base_path('routes/channels.php');

        RateLimiter::for('chat', function (Request $request): Limit {
            $participant = $request->attributes->get('participant');
            $key = $participant !== null
                ? 'chat:participant:'.$participant->id
                : 'chat:ip:'.$request->ip();

            return Limit::perMinutes(1, 30)
                ->by($key)
                ->response(function () {
                    return response()->json([
                        'success' => false,
                        'error' => [
                            'code' => 'RATE_LIMITED',
                            'message' => 'You are sending messages too quickly. Please wait a moment.',
                        ],
                    ], 429);
                });
        });

        RateLimiter::for('join', function (Request $request): Limit {
            $slug = (string) $request->route('slug', 'unknown');

            return Limit::perMinute(15)->by('join:'.$slug.':'.$request->ip());
        });
    }
}
