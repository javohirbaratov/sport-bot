#!/usr/bin/env bash
# Lokal ishlab chiqish uchun: bot tarmoq xatosi bilan yiqilsa, 3 soniyadan so'ng qayta ishga tushadi.
# Production'da polling o'rniga webhook ishlatiladi (README ga qarang).
cd "$(dirname "$0")/.." || exit 1
while true; do
    php artisan nutgram:run
    echo "[bot] to'xtadi (kod $?), 3 soniyadan so'ng qayta ishga tushadi..."
    sleep 3
done
