<?php

/** @var Nutgram $bot */

use App\Telegram\BotFlow;
use SergiX44\Nutgram\Nutgram;

/*
| O'quvchilar boti handlerlari. Butun ssenariy App\Telegram\BotFlow ichida.
| (Hakamlar boti alohida: routes/judge-telegram.php)
*/

$bot->onCommand('start', [BotFlow::class, 'handleMessage'])->description('Boshlash / asosiy menyu');

$bot->onCallbackQueryData('region:{id}', [BotFlow::class, 'handleRegionChoice']);
$bot->onCallbackQueryData('grade:{grade}', [BotFlow::class, 'handleGradeChoice']);
$bot->onCallbackQueryData('appeal:write', [BotFlow::class, 'handleAppealWrite']);

$bot->onMessage([BotFlow::class, 'handleMessage']);

$bot->onException(function (Nutgram $bot, Throwable $e) {
    if (app()->runningUnitTests()) {
        throw $e;
    }

    report($e);
    $bot->sendMessage("⚠️ Xatolik yuz berdi. Iltimos, birozdan so'ng qayta urinib ko'ring yoki /start yuboring.");
});
