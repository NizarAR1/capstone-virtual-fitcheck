<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Kategori extends Model
{
    protected $table = 'kategori';

    protected $fillable = [
        'nama_kategori',
    ];

    /**
     * Pakaian yang termasuk dalam kategori ini (N:M).
     */
    public function pakaian(): BelongsToMany
    {
        return $this->belongsToMany(Pakaian::class, 'pakaian_kategori', 'kategori_id', 'pakaian_id');
    }
}
