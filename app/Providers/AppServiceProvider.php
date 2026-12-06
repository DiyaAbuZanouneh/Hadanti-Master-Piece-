<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use App\Models\Booking;
use App\Models\Nursery;
use App\Models\Payment;
use App\Models\Review;
use App\Models\Ticket;
use App\Models\User;
use App\Observers\AdminNotificationObserver;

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
        RateLimiter::for('login', function (Request $request) {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower($email) : '';

            return [
                Limit::perMinute(20)->by('login-ip:' . $request->ip()),
                Limit::perMinute(5)->by('login:' . $email . '|' . $request->ip()),
            ];
        });


        RateLimiter::for('otp-send', function (Request $request) {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower($email) : '';

            return [
                Limit::perMinute(10)->by('otp-ip:' . $request->ip()),
                Limit::perMinutes(10, 3)->by('otp-email:' . $email),
            ];
        });

        RateLimiter::for('otp-reset', fn (Request $request) => Limit::perMinute(10)->by('otp-reset:' . $request->ip()));
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(10)->by('register:' . $request->ip()));

        foreach ([Nursery::class, User::class, Ticket::class, Booking::class, Payment::class, Review::class] as $model) {
            $model::observe(AdminNotificationObserver::class);
        }

    }
}