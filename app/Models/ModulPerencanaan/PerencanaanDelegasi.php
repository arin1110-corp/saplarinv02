<?php

namespace App\Models\ModulPerencanaan;

use Illuminate\Database\Eloquent\Model;
use App\Models\ModelUser;

class PerencanaanDelegasi extends Model
{
    protected $table = 'saplarin_perencanaan_delegasi';

    protected $primaryKey = 'saplarin_perencanaan_delegasi_id';

    protected $fillable = [
        'saplarin_perencanaan_delegasi_user_id',
        'saplarin_perencanaan_delegasi_sub_kegiatan_uid',
        'saplarin_perencanaan_delegasi_nama_sub_kegiatan',
        'saplarin_perencanaan_delegasi_delegated_by',
        'saplarin_perencanaan_delegasi_catatan',
        'saplarin_perencanaan_delegasi_tanggal_mulai',
        'saplarin_perencanaan_delegasi_tanggal_selesai',
        'saplarin_perencanaan_delegasi_status',
    ];

    protected $casts = [
        'saplarin_perencanaan_delegasi_tanggal_mulai' => 'date',
        'saplarin_perencanaan_delegasi_tanggal_selesai' => 'date',
    ];

    public function operator()
    {
        return $this->belongsTo(
            ModelUser::class,
            'saplarin_perencanaan_delegasi_user_id',
            'user_id'
        );
    }

    public function pemberiDelegasi()
    {
        return $this->belongsTo(
            ModelUser::class,
            'saplarin_perencanaan_delegasi_delegated_by',
            'user_id'
        );
    }

    public function scopeAktif($query)
    {
        return $query
            ->where('saplarin_perencanaan_delegasi_status', 'aktif')
            ->where(function ($q) {
                $q->whereNull('saplarin_perencanaan_delegasi_tanggal_mulai')
                    ->orWhereDate(
                        'saplarin_perencanaan_delegasi_tanggal_mulai',
                        '<=',
                        today()
                    );
            })
            ->where(function ($q) {
                $q->whereNull('saplarin_perencanaan_delegasi_tanggal_selesai')
                    ->orWhereDate(
                        'saplarin_perencanaan_delegasi_tanggal_selesai',
                        '>=',
                        today()
                    );
            });
    }
}