<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Normalisasi status logbook.
 *
 * Database lama dapat menyimpan status dengan huruf besar/kecil berbeda atau
 * istilah lain ("tertunda", "diproses"). Kelas ini menyatukan semuanya ke
 * tiga kunci: pending, proses, selesai — dan memilih nilai yang benar saat
 * menyimpan (termasuk bila kolom status bertipe ENUM).
 */
class LogbookStatus
{
    public const ALIASES = [
        'pending' => ['pending', 'tertunda', 'menunggu'],
        'proses' => ['proses', 'diproses', 'dalam proses'],
        'selesai' => ['selesai', 'done'],
    ];

    public const LABELS = [
        'pending' => 'Pending',
        'proses' => 'Proses',
        'selesai' => 'Selesai',
    ];

    public const BADGES = [
        'pending' => 'warning',
        'proses' => 'info',
        'selesai' => 'success',
    ];

    public const ICONS = [
        'pending' => 'bi-hourglass-split',
        'proses' => 'bi-arrow-repeat',
        'selesai' => 'bi-check2-circle',
    ];

    /** @var array<int,string>|null nilai ENUM kolom status (cache per request) */
    protected static ?array $enumCache = null;

    /** Kunci status yang tersedia => label. */
    public static function options(): array
    {
        return self::LABELS;
    }

    public static function keys(): array
    {
        return array_keys(self::LABELS);
    }

    public static function key(?string $value): string
    {
        $v = strtolower(trim((string) $value));
        foreach (self::ALIASES as $key => $list) {
            if (in_array($v, $list, true)) {
                return $key;
            }
        }

        return $v;
    }

    public static function label(?string $value): string
    {
        $key = self::key($value);

        return self::LABELS[$key] ?? ucfirst((string) $value);
    }

    public static function badge(?string $value): string
    {
        return self::BADGES[self::key($value)] ?? 'secondary';
    }

    public static function icon(?string $value): string
    {
        return self::ICONS[self::key($value)] ?? 'bi-circle';
    }

    public static function aliases(string $key): array
    {
        return self::ALIASES[strtolower($key)] ?? [];
    }

    /**
     * Nilai yang disimpan ke database untuk kunci tertentu.
     * Jika kolom status bertipe ENUM, gunakan nilai ENUM yang cocok.
     */
    public static function dbValue(string $key): string
    {
        $key = self::key($key);

        foreach (self::enumValues() as $enum) {
            if (self::key($enum) === $key) {
                return $enum;
            }
        }

        return self::LABELS[$key] ?? ucfirst($key);
    }

    /** Baca nilai ENUM kolom logbook.status (khusus MySQL/MariaDB). */
    public static function enumValues(): array
    {
        if (self::$enumCache !== null) {
            return self::$enumCache;
        }

        self::$enumCache = [];

        try {
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $kolom = DB::selectOne("SHOW COLUMNS FROM logbook LIKE 'status'");
                $tipe = $kolom->Type ?? '';
                if (stripos($tipe, 'enum(') === 0 && preg_match_all("/'((?:[^']|'')*)'/", $tipe, $m)) {
                    self::$enumCache = array_map(fn ($v) => str_replace("''", "'", $v), $m[1]);
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return self::$enumCache;
    }
}
