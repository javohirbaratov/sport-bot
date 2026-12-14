<?php

/** @var Nutgram $bot */

use App\Telegram\BotFlow;
use SergiX44\Nutgram\Nutgram;

/*
| Telegram bot handlerlari. Butun ssenariy App\Telegram\BotFlow ichida.
*/

$bot->onCommand('start', [BotFlow::class, 'handleMessage'])->description('Boshlash / joriy topshiriq');

$bot->onCallbackQueryData('sport:{id}', [BotFlow::class, 'handleSportChoice']);

$bot->onMessage([BotFlow::class, 'handleMessage']);

$bot->onException(function (Nutgram $bot, Throwable $e) {
    if (app()->runningUnitTests()) {
        throw $e;
    }

    report($e);
    $bot->sendMessage("⚠️ Xatolik yuz berdi. Iltimos, birozdan so'ng qayta urinib ko'ring yoki /start yuboring.");
});
