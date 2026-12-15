<?php

namespace App\Providers;

use App\Services\Sms\EskizSmsSender;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use App\Telegram\Judge\JudgeBot;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(SmsSender::class, fn () => match (config('services.sms.driver')) {
            'eskiz' => new EskizSmsSender(
                (string) config('services.eskiz.email'),
                (string) config('services.eskiz.password'),
                (string) config('services.eskiz.from'),
            ),
            default => new LogSmsSender,
        });

        $this->app->singleton(JudgeBot::BINDING, fn ($app) => JudgeBot::make($app));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
