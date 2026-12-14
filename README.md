# Sport Bot

Telegram bot + admin panel (Laravel 12, Inertia React, shadcn/ui, Nutgram).

## Bot ssenariysi
1. `/start` → foydalanuvchi kontaktini yuboradi (faqat o'zinikini).
2. Qayerda o'qishini yozadi.
3. Sport turini ro'yxatdan tanlaydi.
4. Shu sport turining topshiriqlari tartib raqami bo'yicha ketma-ket keladi; har biriga video yuboradi (20 MB gacha).
5. Hammasi bajarilsa kutish holatiga o'tadi; admin yangi topshiriq qo'shsa, unga avtomatik yuboriladi.

## Ishga tushirish (lokal)
```bash
cp .env.example .env   # TELEGRAM_TOKEN ni @BotFather'dan qo'ying
php artisan key:generate
php artisan migrate --seed
php artisan admin:create
composer dev           # server + queue + vite + bot (polling, yiqilsa o'zi qayta turadi)
```

## Production
- `TELEGRAM_TOKEN`, `APP_ENV=production`, `APP_URL=https://...` (HTTPS shart)
- Webhook: `php artisan nutgram:hook:set https://domen/telegram/webhook`
- Queue worker doimiy ishlashi kerak (`php artisan queue:work`) — videolarni yuklab olish va yangi topshiriqlarni yuborish shu orqali.
- Videolar `storage/app/private/submissions` ichida saqlanadi.
- `.env` o'zgarsa: `php artisan queue:restart` (worker eski qiymatlarni xotirada saqlaydi).
- Sekin tarmoq uchun so'rov kutish vaqti: `TELEGRAM_TIMEOUT` (standart 30 soniya).
