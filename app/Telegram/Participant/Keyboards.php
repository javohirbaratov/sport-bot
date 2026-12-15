<?php

namespace App\Telegram\Participant;

use App\Models\Region;
use App\Support\Settings;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardMarkup;
use SergiX44\Nutgram\Telegram\Types\Keyboard\KeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardMarkup;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardRemove;

class Keyboards
{
    public const TASKS = '📝 Topshiriqlar';

    public const RESULTS = '📊 Natijalarim';

    public const APPEAL = '✉️ Apellyatsiya';

    public const CANCEL = '❌ Bekor qilish';

    public const RESEND_CODE = '🔁 Kodni qayta yuborish';

    public const CHANGE_PHONE = '✏️ Raqamni o\'zgartirish';

    public const SHARE_PHONE = '📱 Raqamimni ulashish';

    public static function mainMenu(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(resize_keyboard: true, is_persistent: true)
            ->addRow(KeyboardButton::make(self::TASKS), KeyboardButton::make(self::RESULTS))
            ->addRow(KeyboardButton::make(self::APPEAL));
    }

    public static function remove(): ReplyKeyboardRemove
    {
        return ReplyKeyboardRemove::make(true);
    }

    public static function cancel(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(resize_keyboard: true)->addRow(KeyboardButton::make(self::CANCEL));
    }

    public static function regions(): ?InlineKeyboardMarkup
    {
        $regions = Region::query()->active()->ordered()->get();

        if ($regions->isEmpty()) {
            return null;
        }

        $keyboard = InlineKeyboardMarkup::make();
        foreach ($regions->chunk(2) as $row) {
            $keyboard->addRow(...$row->map(
                fn (Region $r) => InlineKeyboardButton::make(($r->type->value === 'city' ? '🏙 ' : '').$r->name, callback_data: 'region:'.$r->id)
            )->values()->all());
        }

        return $keyboard;
    }

    public static function grades(): InlineKeyboardMarkup
    {
        $keyboard = InlineKeyboardMarkup::make();
        foreach (array_chunk(range(1, 11), 4) as $row) {
            $keyboard->addRow(...array_map(
                fn (int $g) => InlineKeyboardButton::make("{$g}-sinf", callback_data: 'grade:'.$g),
                $row,
            ));
        }

        return $keyboard;
    }

    public static function phone(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(resize_keyboard: true, input_field_placeholder: '+998 90 123 45 67')
            ->addRow(KeyboardButton::make(self::SHARE_PHONE, request_contact: true));
    }

    public static function smsCode(): ReplyKeyboardMarkup
    {
        return ReplyKeyboardMarkup::make(resize_keyboard: true, input_field_placeholder: '12345')
            ->addRow(KeyboardButton::make(self::RESEND_CODE), KeyboardButton::make(self::CHANGE_PHONE));
    }

    public static function appeal(): InlineKeyboardMarkup
    {
        $keyboard = InlineKeyboardMarkup::make();

        foreach ((array) Settings::get('contact_usernames') as $username) {
            $username = ltrim(trim((string) $username), '@');
            if ($username !== '') {
                $keyboard->addRow(InlineKeyboardButton::make("💬 @{$username}", url: "https://t.me/{$username}"));
            }
        }

        return $keyboard->addRow(InlineKeyboardButton::make('✍️ Xabar yozish', callback_data: 'appeal:write'));
    }
}
