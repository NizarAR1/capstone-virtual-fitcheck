<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SesiCoba extends Model
{
    protected $table = 'sesi_coba';

    protected $fillable = [
        'pengguna_id',
        'pakaian_id',
        'foto_kamera',
        'hasil_ai',
        'status',
        'catatan_kecocokan',
    ];

    /**
     * Pengguna yang melakukan sesi coba.
     */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    /**
     * Pakaian yang dicoba pada sesi ini.
     */
    public function pakaian(): BelongsTo
    {
        return $this->belongsTo(Pakaian::class, 'pakaian_id');
    }
}
