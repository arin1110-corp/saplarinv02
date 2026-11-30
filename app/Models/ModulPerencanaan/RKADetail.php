<?php

namespace App\Models\ModulPerencanaan;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RKADetail extends Model
{
    protected $table = 'saplarin_perencanaan_rka_detail';

    protected $primaryKey = 'saplarin_perencanaan_rka_detail_id';

    protected $guarded = [];

    protected $casts = [
        'saplarin_perencanaan_rka_detail_volume' => 'decimal:4',
        'saplarin_perencanaan_rka_detail_harga' => 'decimal:2',
        'saplarin_perencanaan_rka_detail_ppn' => 'decimal:2',
        'saplarin_perencanaan_rka_detail_jumlah' => 'decimal:2',
    ];

    public function rka(): BelongsTo
    {
        return $this->belongsTo(
            RKA::class,
            'saplarin_perencanaan_rka_detail_rka_id',
            'saplarin_perencanaan_rka_id'
        );
    }
}