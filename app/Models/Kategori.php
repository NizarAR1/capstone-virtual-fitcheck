<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kategori extends Model
{
    protected $table = 'kategori';

    protected $fillable = [
        'nama_kategori',
    ];

    public function pakaian()
    {
        return $this->belongsToMany(Pakaian::class, 'pakaian_kategori', 'kategori_id', 'pakaian_id');
    }
}