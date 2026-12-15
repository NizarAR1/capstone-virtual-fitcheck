<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use Notifiable;

    protected $table = 'pengguna';

    protected $fillable = [
        'nama',
        'email',
        'password',
        'foto_tubuh',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function pakaian()
    {
        return $this->hasMany(Pakaian::class, 'pengguna_id');
    }

    public function sesiCoba()
    {
        return $this->hasMany(SesiCoba::class, 'pengguna_id');
    }
}
