<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengguna extends Model
{
    protected $table = 'pengguna';

    protected $fillable = [
        'nama',
        'email',
        'foto_tubuh',
        'role',
    ];

    public function pakaian()
    {
        return $this->hasMany(Pakaian::class, 'pengguna_id');
    }

    public function sesiCoba()
    {
        return $this->hasMany(SesiCoba::class, 'pengguna_id');
    }
}