<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('verifikasi-wajah', function (Request $request) {
            return Limit::perMinute(10)->by('wajah:'.($request->user()?->id ?: $request->ip()))->response(function (Request $request, array $headers) {
                $message = 'Terlalu banyak percobaan verifikasi wajah. Silakan tunggu 1 menit sebelum mencoba kembali.';

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'match' => false,
                        'message' => $message,
                    ], 429, $headers);
                }

                return response($message, 429, $headers);
            });
        });
    }
}
