<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengguna extends Model
{
    protected $table = 'pengguna';

    protected $fillable = [
        'nama',
        'email',
        'foto_tubuh',
        'role',
    ];

    /**
     * Pakaian yang diunggah oleh pengguna (1:N).
     */
    public function pakaian(): HasMany
    {
        return $this->hasMany(Pakaian::class, 'pengguna_id');
    }

    /**
     * Riwayat sesi virtual try-on milik pengguna (1:N).
     */
    public function sesiCoba(): HasMany
    {
        return $this->hasMany(SesiCoba::class, 'pengguna_id');
    }
}
