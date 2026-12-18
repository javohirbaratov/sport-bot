<?php

namespace App\Telegram\Participant;

use App\Models\Mahalla;
use App\Models\Region;
use App\Support\AgeGroup;
use App\Support\Settings;
use Illuminate\Support\Collection;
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

    public const SHARE_PHONE = '📱 Raqamimni ulashish';

    /** Mahalla ro'yxatining bir sahifasidagi tugmalar soni. */
    public const MAHALLAS_PER_PAGE = 16;

    /** Nogironlik turlari (oxirgisi — "Boshqa": o'quvchi o'zi yozadi). */
    public const DISABILITY_TYPES = ['Tayanch-harakat', "Ko'rish", 'Eshitish', 'Nutq', 'Boshqa'];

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

    public static function gender(): InlineKeyboardMarkup
    {
        return InlineKeyboardMarkup::make()->addRow(
            InlineKeyboardButton::make("👦 O'g'il bola", callback_data: 'gender:male'),
            InlineKeyboardButton::make('👧 Qiz bola', callback_data: 'gender:female'),
        );
    }

    /**
     * Hudud mahallalarining bitta sahifasi yoki qidiruv natijalari ($list berilsa).
     *
     * @param  Collection<int, Mahalla>|null  $list
     */
    public static function mahallas(Region $region, int $page = 0, ?Collection $list = null): InlineKeyboardMarkup
    {
        $all = $list ?? $region->mahallas()->active()->orderBy('name')->get(['id', 'name']);
        $pages = max(1, (int) ceil($all->count() / self::MAHALLAS_PER_PAGE));
        $page = $list ? 0 : max(0, min($page, $pages - 1));
        $items = $list ? $all->take(24) : $all->slice($page * self::MAHALLAS_PER_PAGE, self::MAHALLAS_PER_PAGE);

        $keyboard = InlineKeyboardMarkup::make();
        foreach ($items->chunk(2) as $row) {
            $keyboard->addRow(...$row->map(fn (Mahalla $m) => InlineKeyboardButton::make($m->name, callback_data: 'mahalla:'.$m->id))->values()->all());
        }

        if (! $list && $pages > 1) {
            $keyboard->addRow(
                InlineKeyboardButton::make('◀️', callback_data: 'mpage:'.max(0, $page - 1)),
                InlineKeyboardButton::make(($page + 1)." / {$pages}", callback_data: 'noop'),
                InlineKeyboardButton::make('▶️', callback_data: 'mpage:'.min($pages - 1, $page + 1)),
            );
        }

        if ($list) {
            $keyboard->addRow(InlineKeyboardButton::make("📋 To'liq ro'yxat", callback_data: 'mpage:0'));
        }

        return $keyboard->addRow(InlineKeyboardButton::make("➕ Mahallam ro'yxatda yo'q", callback_data: 'mahalla:other'));
    }

    public static function yesNo(string $prefix): InlineKeyboardMarkup
    {
        return InlineKeyboardMarkup::make()->addRow(
            InlineKeyboardButton::make('✅ Ha', callback_data: "{$prefix}:yes"),
            InlineKeyboardButton::make("❌ Yo'q", callback_data: "{$prefix}:no"),
        );
    }

    public static function disabilityTypes(): InlineKeyboardMarkup
    {
        $keyboard = InlineKeyboardMarkup::make();
        foreach (array_chunk(self::DISABILITY_TYPES, 2, true) as $row) {
            $keyboard->addRow(...array_map(
                fn (int $i) => InlineKeyboardButton::make(self::DISABILITY_TYPES[$i], callback_data: 'distype:'.$i),
                array_keys($row),
            ));
        }

        return $keyboard;
    }

    public static function grades(): InlineKeyboardMarkup
    {
        $keyboard = InlineKeyboardMarkup::make();
        foreach (array_chunk(range(1, AgeGroup::MAX_GRADE), 3) as $row) {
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
