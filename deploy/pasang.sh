#!/usr/bin/env bash
# Pemasangan pertama SIMTAMA di hosting (cPanel/VPS), dijalankan sekali setelah `git clone -b rilis`.
#   bash ~/simtama/deploy/pasang.sh
# Langkah 1: memeriksa PHP & ekstensi, membuat .env dari contoh bila belum ada (lalu berhenti agar .env diisi).
# Langkah 2 (jalankan lagi setelah .env diisi): APP_KEY, migrate + seed, storage:link, optimize.

utama() {
    set -uo pipefail
    local DIR PHP KURANG
    DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
    PHP="${PHP_BIN:-php}"
    cd "$DIR" || return 1

    echo "== Memeriksa PHP ($PHP) =="
    "$PHP" -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);' || {
        echo "PHP minimal 8.3. Versi sekarang: $("$PHP" -r 'echo PHP_VERSION;')"
        echo "Pilih versi PHP di cPanel → Select PHP Version, atau isi PHP_BIN=/path/ke/php."
        return 1
    }
    KURANG=$("$PHP" -r '$w=["pdo_mysql","mbstring","openssl","tokenizer","xml","ctype","fileinfo","curl","zip","gd","intl","bcmath"];echo implode(" ",array_filter($w,fn($e)=>!extension_loaded($e)));')
    echo "PHP $("$PHP" -r 'echo PHP_VERSION;')"
    if [ -n "$KURANG" ]; then
        echo "Ekstensi PHP belum aktif: $KURANG"
        echo "Aktifkan di cPanel → Select PHP Version → Extensions, lalu jalankan lagi."
        return 1
    fi

    if [ ! -f .env ]; then
        cp .env.example .env
        sed -i 's/^APP_ENV=.*/APP_ENV=production/; s/^APP_DEBUG=.*/APP_DEBUG=false/' .env
        echo
        echo ".env dibuat dari contoh. Isi dulu: APP_URL, DB_DATABASE, DB_USERNAME, DB_PASSWORD, MAIL_*, ADMIN_*"
        echo "(SIMTAMA_DATA_CONTOH=true bila ingin data contoh), lalu jalankan skrip ini lagi."
        return 0
    fi

    grep -q '^APP_KEY=base64:' .env || "$PHP" artisan key:generate --force || return 1
    "$PHP" artisan migrate --seed --force || return 1
    [ -e public/storage ] || "$PHP" artisan storage:link
    "$PHP" artisan optimize || return 1
    chmod -R ug+rwX storage bootstrap/cache

    echo
    echo "Selesai. Pasang dua cron di cPanel → Cron Jobs (ganti /home/USER sesuai akunmu):"
    echo "  * * * * *    cd $DIR && $PHP artisan schedule:run >> /dev/null 2>&1"
    echo "  */5 * * * *  bash $DIR/deploy/tarik.sh >> /dev/null 2>&1"
}

utama "$@"
exit $?
