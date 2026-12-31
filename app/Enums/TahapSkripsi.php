<?php

namespace App\Enums;

/** Tahap skripsi (state machine). Fase berikutnya menambah transisi. */
enum TahapSkripsi: string
{
    case Proposal = 'proposal';
    case Sempro = 'sempro';
    case Penelitian = 'penelitian';
    case Semhas = 'semhas';
    case Artikel = 'artikel';
    case Sidang = 'sidang';
    case RevisiAkhir = 'revisi_akhir';
    case Lulus = 'lulus';

    public function label(): string
    {
        return match ($this) {
            self::Proposal => 'Bimbingan proposal',
            self::Sempro => 'Seminar Proposal',
            self::Penelitian => 'Penelitian',
            self::Semhas => 'Seminar Hasil',
            self::Artikel => 'Artikel & LoA',
            self::Sidang => 'Sidang',
            self::RevisiAkhir => 'Administrasi akhir',
            self::Lulus => 'Lulus',
        };
    }
}
