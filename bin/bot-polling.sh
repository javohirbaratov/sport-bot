#!/usr/bin/env bash
# Lokal ishlab chiqish uchun: jarayon tarmoq xatosi yoki kompyuter uyqusi tufayli yiqilsa,
# 3 soniyadan so'ng qayta ishga tushadi.
# Foydalanish: bin/bot-polling.sh            → o'quvchilar boti (nutgram:run)
#              bin/bot-polling.sh judge      → hakamlar boti (judge-bot:run)
#              bin/bot-polling.sh queue      → queue worker (videolarni yuklab olish va h.k.)
# Production'da polling o'rniga webhook, queue uchun supervisor ishlatiladi (README ga qarang).
cd "$(dirname "$0")/.." || exit 1
case "$1" in
    judge) args=(judge-bot:run) ;;
    queue) args=(queue:listen --tries=3 --timeout=300) ;;
    *) args=(nutgram:run) ;;
esac
while true; do
    php artisan "${args[@]}"
    echo "[${args[0]}] to'xtadi (kod $?), 3 soniyadan so'ng qayta ishga tushadi..."
    sleep 3
done
