<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model tabel `dokumentasi` (foto kegiatan logbook).
 * File disimpan di public/uploads/dokumentasi/{nama_file}.
 *
 * @property int $id_dokumentasi
 * @property int $id_logbook
 * @property string $nama_file
 */
class Dokumentasi extends Model
{
    protected $table = 'dokumentasi';

    protected $primaryKey = 'id_dokumentasi';

    public $timestamps = false;

    protected $fillable = ['id_logbook', 'nama_file'];

    public function logbook(): BelongsTo
    {
        return $this->belongsTo(Logbook::class, 'id_logbook', 'id_logbook');
    }

    /** Path relatif terhadap folder public. */
    public function getRelativePathAttribute(): string
    {
        return config('deliriport.upload.dokumentasi').'/'.basename($this->nama_file);
    }

    public function getFullPathAttribute(): string
    {
        return public_path($this->relative_path);
    }

    public function getUrlAttribute(): string
    {
        return asset($this->relative_path);
    }

    public function fileExists(): bool
    {
        return is_file($this->full_path);
    }
}
