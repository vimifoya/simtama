<?php

namespace App\Enums;

enum Jalur: string
{
    case Reguler = 'reguler';
    case Publikasi = 'publikasi';

    public function label(): string
    {
        return match ($this) {
            self::Reguler => 'Reguler',
            self::Publikasi => 'Publikasi Ilmiah',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $j) => [$j->value => $j->label()])->all();
    }
}
