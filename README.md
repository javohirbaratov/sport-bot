# Futbol seleksiyasi platformasi

Ikki Telegram bot + yopiq admin panel (Laravel 12, Inertia React, shadcn/ui, Nutgram, PostgreSQL).

## Tarkibi
- **Ishtirokchi boti** (`TELEGRAM_TOKEN`):
  - Anketa: F.I.Sh. → tug'ilgan yil → hudud → manzil → maktab → sinf → telefon → SMS kod.
  - So'ng unikal ID beriladi (#10001…).
  - Menyu: Topshiriqlar (3 bosqich, namunaviy video + video qabul qilish, 20 MB gacha), Natijalarim, Apellyatsiya.
- **Hakamlar boti** (`JUDGE_TELEGRAM_TOKEN`):
  - Hakam admin paneldan olingan bir martalik kod bilan ulanadi.
  - Videoni faqat ishtirokchi ID raqami bilan ko'radi va tugmalar bilan baholaydi.
  - Belgilangan sondagi hakam baholagach, o'rtacha ball yakuniy ball bo'ladi va ishtirokchiga xabar boradi.
- **Admin panel**:
  - Kirish: login + parol + 2FA (Google Authenticator, majburiy).
  - Shaxsiy ma'lumotlar faqat **bosh admin**ga (`super_admin`) ko'rinadi, oddiy admin faqat ID ni ko'radi.
  - Bo'limlar: ishtirokchilar va TOP reyting (hudud/maktab/sinf filtri, Excel va PDF eksport), videolar (qayta yuklashga qaytarish), apellyatsiyalar (3 ish kuni muddati), bosqich va topshiriqlar, hakamlar (chetlanish nazorati), hududlar, sozlamalar (ball shkalasi, hakamlar soni, mas'ullar, matnlar).

Shaxsiy ma'lumotlar (F.I.Sh., manzil, telefon) bazada shifrlangan holda saqlanadi (`APP_KEY` bilan).
Qidiruv uchun HMAC indekslar ishlatiladi. **`APP_KEY` ni yo'qotish = ma'lumotlarni yo'qotish.**

## Ishga tushirish (lokal)
```bash
cp .env.example .env       # TELEGRAM_TOKEN, JUDGE_TELEGRAM_TOKEN, DB_* ni to'ldiring
php artisan key:generate
php artisan migrate --seed # 3 bosqich, namunaviy topshiriqlar (local'da namunaviy hududlar ham)
php artisan admin:create   # rol: super_admin yoki admin
composer dev               # server + queue + vite + ikkala bot (polling)
```
- SMS: lokalda `SMS_DRIVER=log` — kod `storage/logs/laravel.log` ga yoziladi.
- Real yuborish uchun `SMS_DRIVER=eskiz` + `ESKIZ_EMAIL`, `ESKIZ_PASSWORD`, `ESKIZ_FROM`. Eskiz'da SMS shabloni moderatsiyadan o'tgan bo'lishi kerak.
- 2FA qurilmasi yo'qolsa: `php artisan admin:reset-2fa email@domen`.

## Production
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...` (HTTPS shart).
- Webhooklar:
  - `php artisan nutgram:hook:set https://domen/telegram/webhook`
  - `php artisan judge-bot:run --set-webhook=https://domen/telegram/judge-webhook`
- Bot buyruqlari menyusi: `php artisan nutgram:register-commands` va `php artisan judge-bot:run --register-commands`.
- Queue worker doimiy ishlashi kerak (`php artisan queue:work`). U videolarni yuklab olish va topshiriqlarni yuborishni bajaradi.
- `.env` o'zgarsa: `php artisan queue:restart`.
- Videolar `storage/app/private/submissions` da, namunaviy videolar `storage/app/public/samples` da (`php artisan storage:link`).
