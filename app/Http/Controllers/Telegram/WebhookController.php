<?php

namespace App\Http\Controllers\Telegram;

use App\Http\Controllers\Controller;
use App\Telegram\Judge\JudgeBot;
use SergiX44\Nutgram\Nutgram;

class WebhookController extends Controller
{
    /**
     * Production'da Telegram yangilanishlarni shu manzilga yuboradi.
     * Manzilni o'rnatish: php artisan nutgram:hook:set https://domen/telegram/webhook
     */
    public function __invoke(Nutgram $bot): void
    {
        $bot->run();
    }

    /**
     * Hakamlar boti webhooki: php artisan judge-bot:run --set-webhook=https://domen/telegram/judge-webhook
     */
    public function judge(): void
    {
        app(JudgeBot::BINDING)->run();
    }
}
