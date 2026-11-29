<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Schema;

/**
 * Model tabel `users` (database lama db_deliriport).
 *
 * @property int $id_user
 * @property string $nama
 * @property string $username
 * @property string $role      petugas | supervisor
 * @property string $status    aktif | menunggu | nonaktif
 * @property string|null $email
 * @property string|null $no_hp
 * @property string|null $unit_kerja
 * @property string|null $foto
 */
class User extends Authenticatable
{
    public const ROLES = [
        'petugas' => 'Petugas',
        'supervisor' => 'Supervisor',
    ];

    public const STATUSES = [
        'aktif' => 'Aktif',
        'menunggu' => 'Menunggu',
        'nonaktif' => 'Nonaktif',
    ];

    /** Username yang tidak boleh dipakai/dikenali (bekas role Admin yang sudah dihapus). */
    public const RESERVED_USERNAMES = ['admin', 'administrator'];

    protected $table = 'users';

    protected $primaryKey = 'id_user';

    // Tabel lama hanya memiliki created_at (tanpa updated_at).
    public const UPDATED_AT = null;

    protected $fillable = [
        'nama', 'username', 'password', 'role', 'status',
        'email', 'no_hp', 'unit_kerja', 'foto',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    /**
     * Aturan sistem: HANYA BOLEH ADA SATU akun Supervisor.
     * Akun baru berole supervisor (atau perubahan role menjadi supervisor)
     * ditolak bila sudah ada supervisor lain.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->roleKey() !== 'supervisor') {
                return;
            }
            if ($user->exists && ! $user->isDirty('role')) {
                return;
            }

            $adaLain = static::role('supervisor')
                ->when($user->exists, fn ($q) => $q->where('id_user', '!=', $user->getKey()))
                ->exists();

            if ($adaLain) {
                throw new \DomainException('Hanya boleh ada satu akun Supervisor.');
            }
        });
    }

    public static function usernameReserved(string $username): bool
    {
        return in_array(mb_strtolower(trim($username)), self::RESERVED_USERNAMES, true);
    }

    /**
     * Abaikan remember_token bila kolomnya belum dibuat (migration belum dijalankan).
     */
    public function setRememberToken($value): void
    {
        if (static::hasRememberColumn()) {
            parent::setRememberToken($value);
        }
    }

    public static function hasRememberColumn(): bool
    {
        static $ada = null;

        return $ada ??= Schema::hasColumn('users', 'remember_token');
    }

    /* ------------------------------------------------------------------
     | Relasi
     | Tabel logbook menyimpan NAMA petugas (kolom `petugas`), bukan id_user,
     | sesuai struktur database lama. Relasi dibuat berdasarkan kolom nama.
     * ------------------------------------------------------------------ */

    public function logbooks(): HasMany
    {
        return $this->hasMany(Logbook::class, 'petugas', 'nama');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'id_user', 'id_user');
    }

    /* ------------------------------------------------------------------
     | Helper role & status (tidak peka huruf besar/kecil)
     * ------------------------------------------------------------------ */

    public function roleKey(): string
    {
        return strtolower(trim((string) $this->role));
    }

    public function statusKey(): string
    {
        return strtolower(trim((string) $this->status));
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->roleKey(), array_map('strtolower', $roles), true);
    }

    public function isPetugas(): bool
    {
        return $this->roleKey() === 'petugas';
    }

    public function isSupervisor(): bool
    {
        return $this->roleKey() === 'supervisor';
    }

    public function isActive(): bool
    {
        return $this->statusKey() === 'aktif';
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->roleKey()] ?? ucfirst((string) $this->role);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->statusKey()] ?? ucfirst((string) $this->status);
    }

    public function getFotoUrlAttribute(): ?string
    {
        if (! $this->foto) {
            return null;
        }

        $relatif = config('deliriport.upload.profil').'/'.basename($this->foto);

        return is_file(public_path($relatif)) ? asset($relatif) : null;
    }

    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim((string) $this->nama)) ?: [];
        $inisial = '';
        foreach (array_slice($kata, 0, 2) as $k) {
            $inisial .= mb_strtoupper(mb_substr($k, 0, 1));
        }

        return $inisial ?: 'U';
    }

    /* ------------------------------------------------------------------
     | Scope
     * ------------------------------------------------------------------ */

    public function scopeRole(Builder $q, string $role): Builder
    {
        return $q->whereRaw('LOWER(TRIM(role)) = ?', [strtolower($role)]);
    }

    public function scopeStatus(Builder $q, string $status): Builder
    {
        return $q->whereRaw('LOWER(TRIM(status)) = ?', [strtolower($status)]);
    }
}
