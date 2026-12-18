# Futbol seleksiyasi platformasi

Ikki Telegram bot + yopiq admin panel (Laravel 12, Inertia React, shadcn/ui, Nutgram, PostgreSQL).

## Tarkibi
- **Ishtirokchi boti** (`TELEGRAM_TOKEN`):
  - Anketa (12 qadam): F.I.Sh. → tug'ilgan yil → jinsi → tuman/shahar → mahalla (ro'yxatdan tanlash yoki nom bo'yicha qidirish) → ko'cha va uy → maktab → sinf (1–9) → futbol to'garagi (Ha bo'lsa nomi) → nogironlik (Ha bo'lsa turi) → rasm (selfi) → telefon.
  - SMS kod yo'q; o'z kontaktini ulashsa raqam Telegram tasdiqlagan hisoblanadi.
  - Yosh guruhlari: 1-guruh 1–2-sinf, 2-guruh 3–4, 3-guruh 5–6, 4-guruh 7–9.
  - So'ng unikal ID beriladi (#10001…).
  - Menyu: Topshiriqlar (3 bosqich, namunaviy video + video qabul qilish, 20 MB gacha), Natijalarim, Apellyatsiya.
- **Hakamlar boti** (`JUDGE_TELEGRAM_TOKEN`):
  - Hakam /start bosib telefon raqamini yuboradi; admin panelda tasdiqlangach baholay oladi.
  - Videoni faqat ishtirokchi ID raqami bilan ko'radi va tugmalar bilan baholaydi.
  - Belgilangan sondagi hakam baholagach, o'rtacha ball yakuniy ball bo'ladi va ishtirokchiga xabar boradi.
- **Admin panel**:
  - Kirish: login + parol + 2FA (Google Authenticator, majburiy).
  - Shaxsiy ma'lumotlar faqat **bosh admin**ga (`super_admin`) ko'rinadi, oddiy admin faqat ID ni ko'radi.
  - Bo'limlar: ishtirokchilar va TOP reyting (hudud, mahalla, yosh guruhi, jins, to'garak, nogironlik, maktab, sinf filtrlari; Excel va PDF eksport), statistika (tuman → mahalla × yosh guruhlari, kunlik hisobotlar arxivi), mahallalar (Excel'dan yuklash: A — tuman, B — mahalla), videolar (qayta yuklashga qaytarish), apellyatsiyalar (3 ish kuni muddati), bosqich va topshiriqlar, hakamlar (chetlanish nazorati), hududlar, sozlamalar (ball shkalasi, hakamlar soni, mas'ullar, matnlar).

Nogironlik turi va rasm ham shaxsiy ma'lumot: faqat bosh admin ko'radi, hakamlarga ko'rsatilmaydi.
Hududlar va 1097 ta mahalla `RegionSeeder` orqali (`database/data/mahallas.json`, Samarqand viloyati) yuklanadi.

Shaxsiy ma'lumotlar (F.I.Sh., manzil, telefon, nogironlik turi) bazada shifrlangan holda saqlanadi (`APP_KEY` bilan).
Qidiruv uchun HMAC indekslar ishlatiladi. **`APP_KEY` ni yo'qotish = ma'lumotlarni yo'qotish.**

## Ishga tushirish (lokal)
```bash
cp .env.example .env       # TELEGRAM_TOKEN, JUDGE_TELEGRAM_TOKEN, DB_* ni to'ldiring
php artisan key:generate
php artisan migrate --seed # 3 bosqich, topshiriqlar, 16 hudud va mahallalar
php artisan admin:create   # rol: super_admin yoki admin
composer dev               # server + queue + vite + ikkala bot (polling) + rejalashtiruvchi
```
- 2FA qurilmasi yo'qolsa: `php artisan admin:reset-2fa email@domen`.

## Production
- `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...` (HTTPS shart).
- Webhooklar:
  - `php artisan nutgram:hook:set https://domen/telegram/webhook`
  - `php artisan judge-bot:run --set-webhook=https://domen/telegram/judge-webhook`
- Bot buyruqlari menyusi: `php artisan nutgram:register-commands` va `php artisan judge-bot:run --register-commands`.
- Queue worker doimiy ishlashi kerak (`php artisan queue:work`). U videolarni yuklab olish va topshiriqlarni yuborishni bajaradi.
- `.env` o'zgarsa: `php artisan queue:restart`.
- Kunlik hisobot uchun cron: `* * * * * cd /yo'l/sport-bot && php artisan schedule:run >> /dev/null 2>&1`. Vaqt va Telegram chat ID — Platforma sozlamalarida. Qo'lda: `php artisan reports:daily`.
- O'quvchi rasmlari `storage/app/private/photos` da, hisobotlar `storage/app/private/reports` da.
- Videolar `storage/app/private/submissions` da, namunaviy videolar `storage/app/public/samples` da (`php artisan storage:link`).
