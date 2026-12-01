<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pakaian extends Model
{
    protected $table = 'pakaian';

    protected $fillable = [
        'pengguna_id',
        'nama_baju',
        'sumber_marketplace',
        'link_produk',
        'gambar_baju',
        'harga',
    ];

    /**
     * Pengguna yang mengunggah pakaian ini.
     */
    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    /**
     * Kategori gaya pakaian (N:M).
     */
    public function kategori(): BelongsToMany
    {
        return $this->belongsToMany(Kategori::class, 'pakaian_kategori', 'pakaian_id', 'kategori_id');
    }

    /**
     * Riwayat sesi try-on untuk pakaian ini (1:N).
     */
    public function sesiCoba(): HasMany
    {
        return $this->hasMany(SesiCoba::class, 'pakaian_id');
    }
}
