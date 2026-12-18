<?php

namespace App\Telegram\Judge;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Foundation\Application;
use Nutgram\Laravel\RunningMode\LaravelWebhook;
use Psr\Log\LoggerInterface;
use SergiX44\Nutgram\Configuration;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\RunningMode\Polling;

/**
 * Hakamlar (komissiya) uchun alohida Telegram-bot (TZ 4-bo'lim).
 * O'quvchilar boti Nutgram::class sifatida bog'langan; bu bot esa 'judge.bot' nomi bilan.
 */
class JudgeBot
{
    public const BINDING = 'judge.bot';

    /** routes/telegram.php shu nom bilan yaratilgan botni o'tkazib yuboradi. */
    public const NAME = 'judge';

    public static function make(Application $app): Nutgram
    {
        $config = new Configuration(
            clientTimeout: (int) config('nutgram.config.timeout', 30),
            container: $app,
            cache: $app->get(Cache::class),
            logger: $app->get(LoggerInterface::class)->channel(config('nutgram.log_channel', 'null')),
            pollingTimeout: 10,
            botName: self::NAME,
        );

        if ($app->runningUnitTests()) {
            $bot = Nutgram::fake(config: $config);
        } else {
            $bot = new Nutgram((string) config('services.judge_bot.token'), $config);

            if ($app->runningInConsole()) {
                $bot->setRunningMode(Polling::class);
            } else {
                $webhook = new LaravelWebhook(
                    getToken: fn () => request()?->header('X-Telegram-Bot-Api-Secret-Token'),
                    secretToken: self::webhookSecret(),
                );
                $webhook->setSafeMode(true);
                $bot->setRunningMode($webhook);
            }
        }

        (function () use ($bot) {
            require base_path('routes/judge-telegram.php');
        })();

        return $bot;
    }

    public static function webhookSecret(): string
    {
        return hash('sha256', 'judge-bot|'.config('app.key'));
    }
}
