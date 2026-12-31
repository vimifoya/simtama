#!/usr/bin/env bash
# Update SIMTAMA di hosting dari branch `rilis` (dibangun GitHub Actions: vendor + aset sudah ada).
# Dipanggil cron tiap 5 menit, atau manual / lewat SSH dari GitHub Actions:
#   bash ~/simtama/deploy/tarik.sh            # hanya update bila ada rilis baru
#   bash ~/simtama/deploy/tarik.sh --paksa    # jalankan langkah update walau versinya sama
# Variabel opsional: PHP_BIN (bawaan: php), CABANG_RILIS (bawaan: rilis).
#
# Seluruh isi dibungkus satu fungsi: bash membacanya utuh dulu, jadi aman walau file ini ikut diganti git.

utama() {
    set -uo pipefail
    local DIR PHP CABANG PAKSA LOG KUNCI GAGAL LAMA BARU
    DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
    PHP="${PHP_BIN:-php}"
    CABANG="${CABANG_RILIS:-rilis}"
    PAKSA=0
    [ "${1:-}" = "--paksa" ] && PAKSA=1
    LOG="$DIR/storage/logs/deploy.log"
    KUNCI="$DIR/storage/framework/deploy.lock"
    GAGAL="$DIR/storage/framework/deploy.gagal"

    cd "$DIR" || return 1
    catat() { printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" | tee -a "$LOG"; }

    # Satu update saja dalam satu waktu (cron + SSH bisa bertabrakan).
    exec 9>"$KUNCI"
    if ! flock -n 9; then
        echo "Update lain sedang berjalan."
        return 0
    fi

    if ! git fetch -q --depth 1 origin "$CABANG" 2>>"$LOG"; then
        catat "GAGAL mengambil branch $CABANG dari GitHub (cek deploy key / koneksi)."
        return 1
    fi
    LAMA="$(git rev-parse HEAD)"
    BARU="$(git rev-parse FETCH_HEAD)"
    if [ "$PAKSA" = 0 ]; then
        [ "$LAMA" = "$BARU" ] && return 0
        # Rilis yang sudah pernah gagal tidak dicoba ulang tiap 5 menit; tunggu rilis baru atau --paksa.
        [ "$(cat "$GAGAL" 2>/dev/null)" = "$BARU" ] && return 0
    fi

    catat "Update ${LAMA:0:7} -> ${BARU:0:7} ($(git log -1 --pretty=%s FETCH_HEAD))"
    "$PHP" artisan down --retry=30 >>"$LOG" 2>&1 || true

    gagal() {
        catat "GAGAL: $1. Kembali ke ${LAMA:0:7}."
        echo "$BARU" > "$GAGAL"
        git reset -q --hard "$LAMA"
        "$PHP" artisan optimize:clear >>"$LOG" 2>&1
        "$PHP" artisan optimize >>"$LOG" 2>&1
        "$PHP" artisan up >>"$LOG" 2>&1
        return 1
    }

    git reset -q --hard "$BARU" || { gagal "git reset"; return 1; }
    "$PHP" artisan optimize:clear >>"$LOG" 2>&1 || { gagal "optimize:clear"; return 1; }
    "$PHP" artisan migrate --force >>"$LOG" 2>&1 || { gagal "migrate (lihat $LOG)"; return 1; }
    [ -e public/storage ] || "$PHP" artisan storage:link >>"$LOG" 2>&1
    "$PHP" artisan optimize >>"$LOG" 2>&1 || { gagal "optimize"; return 1; }
    "$PHP" artisan queue:restart >>"$LOG" 2>&1
    "$PHP" artisan up >>"$LOG" 2>&1
    rm -f "$GAGAL"
    catat "Selesai: versi $(head -1 RILIS 2>/dev/null | cut -c1-7)"
}

utama "$@"
exit $?
