<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SesiCoba extends Model
{
    protected $table = 'sesi_coba';

    protected $fillable = [
        'pengguna_id',
        'pakaian_id',
        'daftar_item',
        'foto_kamera',
        'hasil_ai',
        'status',
        'catatan_kecocokan',
    ];

    protected function casts(): array
    {
        return [
            'daftar_item' => 'array',
        ];
    }

    public function pengguna()
    {
        return $this->belongsTo(Pengguna::class, 'pengguna_id');
    }

    public function pakaian()
    {
        return $this->belongsTo(Pakaian::class, 'pakaian_id');
    }
}
