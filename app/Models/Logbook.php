<?php

namespace App\Models;

use App\Support\LogbookStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Model tabel `logbook`.
 *
 * @property int $id_logbook
 * @property \Illuminate\Support\Carbon $tanggal
 * @property string $aktivitas
 * @property string $lokasi
 * @property string $petugas   nama petugas (sesuai database lama)
 * @property string $status
 */
class Logbook extends Model
{
    protected $table = 'logbook';

    protected $primaryKey = 'id_logbook';

    // Tabel lama tidak memiliki created_at / updated_at.
    public $timestamps = false;

    // Kolom tanggal bertipe DATE: simpan tanpa jam.
    protected $dateFormat = 'Y-m-d';

    protected $fillable = ['tanggal', 'aktivitas', 'lokasi', 'petugas', 'status'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    /* ---------------- Relasi ---------------- */

    public function dokumentasi(): HasMany
    {
        return $this->hasMany(Dokumentasi::class, 'id_logbook', 'id_logbook')
            ->orderBy('id_dokumentasi');
    }

    public function petugasUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas', 'nama');
    }

    /* ---------------- Accessor ---------------- */

    /** Kode tampilan, contoh: LB-2026-0007 */
    public function getKodeAttribute(): string
    {
        $tahun = $this->tanggal instanceof Carbon ? $this->tanggal->format('Y') : date('Y');

        return 'LB-'.$tahun.'-'.str_pad((string) $this->id_logbook, 4, '0', STR_PAD_LEFT);
    }

    public function getStatusKeyAttribute(): string
    {
        return LogbookStatus::key($this->status);
    }

    public function getStatusLabelAttribute(): string
    {
        return LogbookStatus::label($this->status);
    }

    /* ---------------- Hak akses ---------------- */

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null
            && mb_strtolower(trim($this->petugas)) === mb_strtolower(trim($user->nama));
    }

    /* ---------------- Scope ---------------- */

    /** Batasi data sesuai role: petugas hanya melihat logbook miliknya. */
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $user->isPetugas() ? $q->where('petugas', $user->nama) : $q;
    }

    /** Filter status berdasarkan kunci (pending/proses/selesai) termasuk aliasnya. */
    public function scopeStatusKey(Builder $q, string $key): Builder
    {
        $alias = LogbookStatus::aliases($key);

        if (! $alias) {
            return $q;
        }

        $tanda = implode(',', array_fill(0, count($alias), '?'));

        return $q->whereRaw("LOWER(TRIM(status)) IN ($tanda)", $alias);
    }

    /**
     * Filter umum: cari, tanggal_awal, tanggal_akhir, status, petugas.
     */
    public function scopeFilter(Builder $q, array $f): Builder
    {
        if (! empty($f['cari'])) {
            $cari = trim($f['cari']);
            // Dukung pencarian ID: "12" atau kode "LB-2026-0012"
            $id = preg_match('/^(?:LB-\d{4}-)?(\d+)$/i', $cari, $m) ? (int) $m[1] : 0;
            $q->where(function (Builder $w) use ($cari, $id) {
                $w->where('aktivitas', 'like', "%{$cari}%")
                    ->orWhere('lokasi', 'like', "%{$cari}%")
                    ->orWhere('petugas', 'like', "%{$cari}%");
                if ($id > 0) {
                    $w->orWhere('id_logbook', $id);
                }
            });
        }
        if (! empty($f['tanggal_awal'])) {
            $q->whereDate('tanggal', '>=', $f['tanggal_awal']);
        }
        if (! empty($f['tanggal_akhir'])) {
            $q->whereDate('tanggal', '<=', $f['tanggal_akhir']);
        }
        if (! empty($f['status'])) {
            $q->statusKey($f['status']);
        }
        if (! empty($f['petugas'])) {
            $q->where('petugas', $f['petugas']);
        }

        return $q;
    }
}
