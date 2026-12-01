<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function kategori()
    {
        return $this->belongsToMany(Kategori::class, 'pakaian_kategori', 'pakaian_id', 'kategori_id');
    }

    public function sesiCoba()
    {
        return $this->hasMany(SesiCoba::class, 'pakaian_id');
    }
}