<?php

namespace App\Services;

use App\Enums\Peran;
use App\Enums\StatusUjian;
use App\Models\LogSistem;
use App\Models\SkalaNilai;
use App\Models\Ujian;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

/**
 * TASTED = sistem resmi kampus yang diisi staf; berita acara resmi dicetak dari sana sebelum ujian.
 * Tidak ada integrasi otomatis: SIMTAMA menyiapkan data untuk disalin, staf menandai sudah dicatat,
 * dan perubahan jadwal/penguji setelahnya ditandai "perlu diperbarui". Mahasiswa & dosen tidak melihat apa pun.
 */
class LayananTasted
{
    public const LABEL = [
        'belum' => ['Belum dicatat di TASTED', 'chip-warn'],
        'perlu' => ['Perlu diperbarui di TASTED', 'chip-bad'],
        'nilai' => ['Nilai belum dicatat di TASTED', 'chip-info'],
        'sudah' => ['Sudah dicatat di TASTED', 'chip-ok'],
    ];

    public static function aktif(): bool
    {
        return pengaturan('ba.sumber') === 'tasted';
    }

    public static function catatNilai(): bool
    {
        return self::aktif() && (bool) pengaturan('tasted.catat_nilai');
    }

    /** Data ujian untuk disalin ke TASTED. @return list<array{0: string, 1: string}> */
    public function data(Ujian $u): array
    {
        $u->loadMissing(['skripsi.mahasiswa', 'dosen.dosen']);
        $s = $u->skripsi;
        $m = $s->mahasiswa;
        $dosen = fn (string $p) => $u->dosen->where('peran', $p)->map(fn ($d) => $d->dosen?->nama_lengkap)->filter()->implode('; ') ?: '-';
        $mulai = $u->jadwal_mulai;

        return array_values(array_filter([
            ['Nama', $m->nama],
            ['NPM', $m->nim],
            ['Judul', $u->judul ?: $s->judul],
            $s->kbk ? ['KBK', $s->kbk] : null,
            ['Jalur', ($u->jalur ?? $s->jalur)?->label() ?? '-'],
            ['Jenis ujian', $u->judulLengkap()],
            ['Pembimbing Utama', $dosen('pu')],
            ['Pembimbing Pendamping', $dosen('pp')],
            ['Ketua Penguji', $dosen('ketua')],
            ['Anggota Penguji', $dosen('anggota')],
            ['Tanggal', $mulai?->translatedFormat('l, j F Y') ?? '-'],
            ['Jam', $mulai ? $mulai->format('H.i').($u->jadwal_selesai ? '–'.$u->jadwal_selesai->format('H.i') : '').' WIB' : '-'],
            ['Tempat', trim(($u->ruang ?: '-').($u->mode && $u->mode !== 'luring' ? ' ('.ucfirst($u->mode).($u->tautan_daring ? ': '.$u->tautan_daring : '').')' : ''))],
        ]));
    }

    /** Nilai untuk disalin ke TASTED (opsi tasted.catat_nilai). @return list<array{0: string, 1: string}> */
    public function dataNilai(Ujian $u): array
    {
        $u->loadMissing('dosen.dosen');
        $f = fn ($n) => $n === null ? '-' : number_format((float) $n, 2, ',', '.');
        $baris = $u->dosen->sortBy(fn ($d) => array_search($d->peran, array_keys(Ujian::PERAN), true))
            ->map(fn ($d) => [$d->peranLabel().' · '.($d->dosen?->nama_lengkap ?? '-'), $f($d->nilai)])->values()->all();
        $nilai = $u->nilai ?? $u->dosen->whereNotNull('nilai')->avg('nilai');
        $huruf = $nilai !== null ? SkalaNilai::konversi((float) $nilai)?->huruf : null;
        $baris[] = ['Nilai '.$u->jenis->singkat(), $f($nilai).($huruf ? ' ('.$huruf.')' : '')];
        if ($u->nilai_artikel !== null) {
            $baris[] = ['Nilai artikel', $f($u->nilai_artikel)];
        }
        $baris[] = ['Keputusan', $u->hasil?->label() ?? '-'];

        return $baris;
    }

    /** Staf menandai sudah dicatat (atau sudah diperbarui) di TASTED. */
    public function catat(Ujian $u, User $staf, ?string $nomor = null): void
    {
        abort_unless(self::aktif() && in_array($u->status, [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung, StatusUjian::Selesai, StatusUjian::RevisiDisetujui], true), 422);
        $perbarui = (bool) $u->tasted_ubah_at;
        $u->forceFill([
            'tasted_at' => now(), 'tasted_oleh' => $staf->id, 'tasted_nomor' => filled($nomor) ? trim($nomor) : $u->tasted_nomor,
            'tasted_ubah_at' => null, 'tasted_ubah_ket' => null,
        ])->saveQuietly();
        LogSistem::catat('ujian', $perbarui ? 'tasted_perbarui' : 'tasted_catat', ($perbarui ? 'Memperbarui' : 'Mencatat').' '.$u->jenis->label().' di TASTED'.($u->tasted_nomor ? ' (BA '.$u->tasted_nomor.')' : ''), $u);
    }

    public function batal(Ujian $u, User $staf): void
    {
        $u->forceFill(['tasted_at' => null, 'tasted_oleh' => null, 'tasted_ubah_at' => null, 'tasted_ubah_ket' => null, 'tasted_nilai_at' => null, 'tasted_nilai_oleh' => null])->saveQuietly();
        LogSistem::catat('ujian', 'tasted_batal', 'Membatalkan tanda sudah dicatat di TASTED', $u);
    }

    public function catatNilaiUjian(Ujian $u, User $staf): void
    {
        abort_unless(self::catatNilai() && $u->tasted_at && $u->dikunci_at, 422);
        $u->forceFill(['tasted_nilai_at' => now(), 'tasted_nilai_oleh' => $staf->id])->saveQuietly();
        LogSistem::catat('ujian', 'tasted_nilai', 'Mencatat nilai '.$u->jenis->label().' di TASTED', $u);
    }

    /** Jadwal/penguji berubah setelah dicatat: tandai & kabari staf (sekali sampai diperbarui). */
    public static function tandaiUbah(Ujian $u, string $keterangan): void
    {
        if (! self::aktif() || ! $u->tasted_at) {
            return;
        }
        $pertama = ! $u->tasted_ubah_at;
        $ket = collect(explode(', ', (string) $u->tasted_ubah_ket))->push($keterangan)->filter()->unique()->implode(', ');
        $u->forceFill(['tasted_ubah_at' => now(), 'tasted_ubah_ket' => mb_substr($ket, 0, 255)])->saveQuietly();
        if (! $pertama) {
            return;
        }
        $u->loadMissing('skripsi.mahasiswa');
        $m = $u->skripsi->mahasiswa;
        Notification::send(
            User::role(Peran::Staf->value)->where('is_active', true)->get(),
            Pemberitahuan::dari('tasted_perbarui', ['jenis' => $u->jenis->label(), 'mahasiswa' => "{$m->nama} ({$m->nim})", 'perubahan' => $keterangan], route('kelola.ujian.hari', $u), 'alert'),
        );
    }

    /** Ujian per keadaan untuk rekap & lencana. */
    public static function query(string $keadaan): Builder
    {
        $q = Ujian::query()->where('data_migrasi', false);

        return match ($keadaan) {
            'belum' => $q->whereNull('tasted_at')->whereIn('status', [StatusUjian::Dijadwalkan, StatusUjian::Berlangsung]),
            'perlu' => $q->whereNotNull('tasted_at')->whereNotNull('tasted_ubah_at'),
            'nilai' => self::catatNilai() ? $q->whereNotNull('tasted_at')->whereNull('tasted_ubah_at')->whereNotNull('dikunci_at')->whereNull('tasted_nilai_at') : $q->whereRaw('1 = 0'),
            default => $q->whereNotNull('tasted_at')->whereNull('tasted_ubah_at')->when(self::catatNilai(), fn ($w) => $w->where(fn ($x) => $x->whereNull('dikunci_at')->orWhereNotNull('tasted_nilai_at'))),
        };
    }

    public static function jumlahTugas(): int
    {
        return self::aktif() ? self::query('belum')->count() + self::query('perlu')->count() + self::query('nilai')->count() : 0;
    }
}
