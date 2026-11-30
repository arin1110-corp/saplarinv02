<?php

namespace App\Models\ModulPerencanaan;

use Illuminate\Database\Eloquent\Model;

class RKAImport extends Model
{
    protected $table = 'saplarin_perencanaan_rka';

    protected $primaryKey = 'saplarin_perencanaan_rka_id';

    protected $guarded = [];

    protected $casts = [
        'saplarin_perencanaan_rka_metadata' => 'array',
        'saplarin_perencanaan_rka_tanggal_import' => 'datetime',
    ];
}