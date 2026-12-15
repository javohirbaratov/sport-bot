<?php

namespace App\Console\Commands;

use App\Telegram\Judge\JudgeBot;
use Illuminate\Console\Command;
use SergiX44\Nutgram\Nutgram;

class JudgeBotCommand extends Command
{
    protected $signature = 'judge-bot:run
                            {--set-webhook= : Polling o\'rniga webhook manzilini o\'rnatish (https://domen/telegram/judge-webhook)}
                            {--register-commands : Bot menyusidagi buyruqlarni ro\'yxatdan o\'tkazish}';

    protected $description = 'Hakamlar botini ishga tushirish (lokal: polling)';

    public function handle(): int
    {
        if (! config('services.judge_bot.token')) {
            $this->error('JUDGE_TELEGRAM_TOKEN .env da ko\'rsatilmagan.');

            return self::FAILURE;
        }

        /** @var Nutgram $bot */
        $bot = app(JudgeBot::BINDING);

        if ($url = $this->option('set-webhook')) {
            $bot->setWebhook($url, secret_token: JudgeBot::webhookSecret());
            $this->info("Webhook o'rnatildi: {$url}");

            return self::SUCCESS;
        }

        if ($this->option('register-commands')) {
            $bot->registerMyCommands();
            $this->info('Buyruqlar ro\'yxatdan o\'tkazildi.');

            return self::SUCCESS;
        }

        $this->info('Hakamlar boti ishga tushdi (polling)...');
        $bot->run();

        return self::SUCCESS;
    }
}
