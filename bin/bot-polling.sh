#!/usr/bin/env bash
# Lokal ishlab chiqish uchun: bot tarmoq xatosi bilan yiqilsa, 3 soniyadan so'ng qayta ishga tushadi.
# Foydalanish: bin/bot-polling.sh            → o'quvchilar boti (nutgram:run)
#              bin/bot-polling.sh judge      → hakamlar boti (judge-bot:run)
# Production'da polling o'rniga webhook ishlatiladi (README ga qarang).
cd "$(dirname "$0")/.." || exit 1
cmd="nutgram:run"
[ "$1" = "judge" ] && cmd="judge-bot:run"
while true; do
    php artisan "$cmd"
    echo "[$cmd] to'xtadi (kod $?), 3 soniyadan so'ng qayta ishga tushadi..."
    sleep 3
done
