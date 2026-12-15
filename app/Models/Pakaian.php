<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pakaian extends Model
{
    protected $table = 'pakaian';

    public const JENIS_LABELS = [
        'upper_body' => 'Atasan (Baju/Jaket)',
        'lower_body' => 'Bawahan (Celana/Rok)',
        'dresses' => 'Terusan (Dress/Gamis)',
        'shoes' => 'Sepatu / Alas Kaki',
        'hat' => 'Topi / Headwear',
        'glasses' => 'Kacamata',
        'accessory' => 'Tas / Aksesoris Lain',
    ];

    protected $fillable = [
        'pengguna_id',
        'nama_baju',
        'jenis_item',
        'sumber_marketplace',
        'link_produk',
        'gambar_baju',
        'harga',
    ];

    public function getLabelJenisAttribute(): string
    {
        return self::JENIS_LABELS[$this->jenis_item ?? 'upper_body'] ?? 'Atasan (Baju/Jaket)';
    }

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
