<?php

/** @var Nutgram $bot */

use App\Telegram\BotFlow;
use App\Telegram\Judge\JudgeBot;
use SergiX44\Nutgram\Nutgram;

/*
| O'quvchilar boti handlerlari. Butun ssenariy App\Telegram\BotFlow ichida.
| (Hakamlar boti alohida: routes/judge-telegram.php)
*/

// Nutgram konteynerdan olingan har bir botga shu faylni ulaydi; hakamlar botida bu
// handlerlar bo'lmasligi kerak (aks holda hakamdan ishtirokchi anketasi so'raladi).
if ($bot->getConfig()->botName === JudgeBot::NAME) {
    return;
}

$bot->onCommand('start', [BotFlow::class, 'handleMessage'])->description('Boshlash / asosiy menyu');

$bot->onCallbackQueryData('gender:{value}', [BotFlow::class, 'handleGenderChoice']);
$bot->onCallbackQueryData('region:{id}', [BotFlow::class, 'handleRegionChoice']);
$bot->onCallbackQueryData('mahalla:{id}', [BotFlow::class, 'handleMahallaChoice']);
$bot->onCallbackQueryData('mpage:{page}', [BotFlow::class, 'handleMahallaPage']);
$bot->onCallbackQueryData('club:{answer}', [BotFlow::class, 'handleFootballClubChoice']);
$bot->onCallbackQueryData('disability:{answer}', [BotFlow::class, 'handleDisabilityChoice']);
$bot->onCallbackQueryData('distype:{index}', [BotFlow::class, 'handleDisabilityType']);
$bot->onCallbackQueryData('noop', fn (Nutgram $bot) => $bot->answerCallbackQuery());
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
