<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/** Format tanggal Indonesia, mis. "26 November 2026". */
class Tanggal
{
    public const BULAN = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];

    public static function indo($tanggal, bool $denganJam = false): string
    {
        if (! $tanggal) {
            return '-';
        }

        try {
            $c = $tanggal instanceof Carbon ? $tanggal : Carbon::parse($tanggal);
        } catch (\Throwable $e) {
            return (string) $tanggal;
        }

        $hasil = $c->format('d').' '.self::BULAN[(int) $c->format('n')].' '.$c->format('Y');

        return $denganJam ? $hasil.', '.$c->format('H:i').' WIB' : $hasil;
    }

    public static function bulanSingkat(Carbon $c): string
    {
        return mb_substr(self::BULAN[(int) $c->format('n')], 0, 3).' '.$c->format('y');
    }
}
