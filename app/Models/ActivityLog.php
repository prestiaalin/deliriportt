<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model tabel `activity_logs` (riwayat aktivitas pengguna).
 *
 * @property int $id_activity
 * @property int|null $id_user
 * @property string $aktivitas
 * @property \Illuminate\Support\Carbon $waktu
 */
class ActivityLog extends Model
{
    protected $table = 'activity_logs';

    protected $primaryKey = 'id_activity';

    public $timestamps = false;

    protected $fillable = ['id_user', 'aktivitas', 'waktu'];

    protected function casts(): array
    {
        return ['waktu' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
