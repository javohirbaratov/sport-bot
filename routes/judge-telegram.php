<?php

/** @var Nutgram $bot */

use App\Telegram\Judge\JudgeFlow;
use SergiX44\Nutgram\Nutgram;

/*
| Hakamlar (komissiya) boti handlerlari. Ssenariy App\Telegram\Judge\JudgeFlow ichida.
*/

$bot->onCommand('start', [JudgeFlow::class, 'handleMessage'])->description('Boshlash / menyu');
$bot->onCallbackQueryData('score:{submission}:{value}', [JudgeFlow::class, 'handleScore']);
$bot->onCallbackQueryData('skip:{submission}', [JudgeFlow::class, 'handleSkip']);
$bot->onCallbackQueryData('noop', fn (Nutgram $bot) => $bot->answerCallbackQuery());
$bot->onMessage([JudgeFlow::class, 'handleMessage']);

$bot->onException(function (Nutgram $bot, Throwable $e) {
    if (app()->runningUnitTests()) {
        throw $e;
    }

    report($e);
    $bot->sendMessage("⚠️ Xatolik yuz berdi. Qayta urinib ko'ring.");
});
