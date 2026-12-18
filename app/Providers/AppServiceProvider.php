<?php

namespace App\Providers;

use App\Telegram\Judge\JudgeBot;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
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
