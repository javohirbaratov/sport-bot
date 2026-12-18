<?php

namespace App\Telegram\Judge;

use App\Models\Judge;
use Illuminate\Support\Facades\Log;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Properties\ParseMode;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardRemove;
use Throwable;

/** Admin qarorlari haqida hakamga hakamlar boti orqali xabar. */
class JudgeNotifier
{
    public function approved(Judge $judge): void
    {
        $this->send($judge, "✅ Admin so'rovingizni tasdiqladi. Endi siz komissiya a'zosisiz va videolarni baholay olasiz.\n\n«".JudgeFlow::NEXT.'» tugmasini bosing.', JudgeFlow::menu());
    }

    public function rejected(Judge $judge): void
    {
        $this->send($judge, "❌ Hakamlik so'rovingiz rad etildi. Savollar bo'lsa, tashkilotchilarga murojaat qiling.", ReplyKeyboardRemove::make(true));
    }

    public function deactivated(Judge $judge): void
    {
        $this->send($judge, "⛔ Hakamlik huquqingiz vaqtincha to'xtatildi.", ReplyKeyboardRemove::make(true));
    }

    public function activated(Judge $judge): void
    {
        $this->send($judge, '✅ Hakamlik huquqingiz qayta tiklandi.', JudgeFlow::menu());
    }

    private function send(Judge $judge, string $html, mixed $keyboard): void
    {
        if ($judge->chat_id === null) {
            return;
        }

        try {
            /** @var Nutgram $bot */
            $bot = app(JudgeBot::BINDING);
            $bot->sendMessage(text: $html, chat_id: $judge->chat_id, parse_mode: ParseMode::HTML, reply_markup: $keyboard);
        } catch (Throwable $e) {
            Log::warning('Hakamga xabar yuborilmadi', ['judge_id' => $judge->id, 'error' => $e->getMessage()]);
        }
    }
}
