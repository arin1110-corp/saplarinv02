<?php

namespace App\Models\ModulPerencanaan;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RKA extends Model
{
    protected $table = 'saplarin_perencanaan_rka';

    protected $primaryKey = 'saplarin_perencanaan_rka_id';

    protected $guarded = [];

    protected $casts = [
        'saplarin_perencanaan_rka_metadata' => 'array',
        'saplarin_perencanaan_rka_tanggal_import' => 'datetime',
        'saplarin_perencanaan_rka_total_anggaran' => 'decimal:2',
    ];

    public function detail(): HasMany
    {
        return $this->hasMany(
            RKADetail::class,
            'saplarin_perencanaan_rka_detail_rka_id',
            'saplarin_perencanaan_rka_id'
        )->orderBy('saplarin_perencanaan_rka_detail_urutan');
    }
}