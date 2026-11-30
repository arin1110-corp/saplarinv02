<?php

namespace App\Http\Controllers\ModulPerencanaan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tahunDefault = date('Y') + 1;

        $tahunAnggaran = (int) $request->get('tahun', $tahunDefault);

        $unitKerja = ['Dinas Kebudayaan', 'UPTD Museum Bali', 'UPTD Monumen Perjuangan Rakyat Bali', 'UPTD Taman Budaya'];

        $baseQuery = DB::table('saplarin_perencanaan_rka')->where('saplarin_perencanaan_rka_tahun_anggaran', $tahunAnggaran);

        // ==========================================
        // RINGKASAN UTAMA
        // ==========================================

        $totalRKA = (clone $baseQuery)->count();

        $totalPagu = (clone $baseQuery)->sum('saplarin_perencanaan_rka_total_anggaran');

        $totalSubKegiatan = (clone $baseQuery)->distinct()->count('saplarin_perencanaan_rka_sub_kegiatan_id');

        // ==========================================
        // REKAP STATUS
        // ==========================================

        $statusRKA = (clone $baseQuery)->select('saplarin_perencanaan_rka_status', DB::raw('COUNT(*) as total'))->groupBy('saplarin_perencanaan_rka_status')->pluck('total', 'saplarin_perencanaan_rka_status');

        $rkaMenungguVerifikasi = (int) ($statusRKA['Menunggu Verifikasi'] ?? 0);
        $rkaTerverifikasi = (int) ($statusRKA['Terverifikasi'] ?? 0);
        $rkaPerluPerbaikan = (int) ($statusRKA['Perlu Perbaikan'] ?? 0);
        $rkaDitolak = (int) ($statusRKA['Ditolak'] ?? 0);

        $rkaBelumTerverifikasi = $rkaMenungguVerifikasi + $rkaPerluPerbaikan + $rkaDitolak;

        $persentaseVerifikasi = $totalRKA > 0 ? round(($rkaTerverifikasi / $totalRKA) * 100, 1) : 0;

        // ==========================================
        // PAGU TERVERIFIKASI
        // ==========================================

        $paguTerverifikasi = (clone $baseQuery)->where('saplarin_perencanaan_rka_status', 'Terverifikasi')->sum('saplarin_perencanaan_rka_total_anggaran');

        // ==========================================
        // REKAP PER UNIT KERJA
        // ==========================================

        $rekapDatabase = (clone $baseQuery)
            ->select(
                'saplarin_perencanaan_rka_unit_kerja',
                DB::raw('COUNT(*) as total_rka'),
                DB::raw('SUM(saplarin_perencanaan_rka_total_anggaran) as total_pagu'),
                DB::raw("
                    SUM(
                        CASE
                            WHEN saplarin_perencanaan_rka_status = 'Terverifikasi'
                            THEN 1 ELSE 0
                        END
                    ) as terverifikasi
                "),
                DB::raw("
                    SUM(
                        CASE
                            WHEN saplarin_perencanaan_rka_status = 'Menunggu Verifikasi'
                            THEN 1 ELSE 0
                        END
                    ) as menunggu_verifikasi
                "),
                DB::raw("
                    SUM(
                        CASE
                            WHEN saplarin_perencanaan_rka_status = 'Perlu Perbaikan'
                            THEN 1 ELSE 0
                        END
                    ) as perlu_perbaikan
                "),
                DB::raw("
                    SUM(
                        CASE
                            WHEN saplarin_perencanaan_rka_status = 'Ditolak'
                            THEN 1 ELSE 0
                        END
                    ) as ditolak
                "),
            )
            ->groupBy('saplarin_perencanaan_rka_unit_kerja')
            ->get()
            ->keyBy('saplarin_perencanaan_rka_unit_kerja');

        $rekapUnitKerja = collect($unitKerja)->map(function ($unit) use ($rekapDatabase) {
            $data = $rekapDatabase->get($unit);

            return (object) [
                'unit_kerja' => $unit,
                'total_rka' => (int) ($data->total_rka ?? 0),
                'total_pagu' => (float) ($data->total_pagu ?? 0),
                'terverifikasi' => (int) ($data->terverifikasi ?? 0),
                'menunggu_verifikasi' => (int) ($data->menunggu_verifikasi ?? 0),
                'perlu_perbaikan' => (int) ($data->perlu_perbaikan ?? 0),
                'ditolak' => (int) ($data->ditolak ?? 0),
            ];
        });

        // ==========================================
        // DOKUMEN RKA TERBARU
        // ==========================================

        $rkaTerbaru = (clone $baseQuery)
            ->select(['saplarin_perencanaan_rka_uid', 'saplarin_perencanaan_rka_unit_kerja', 'saplarin_perencanaan_rka_sub_kegiatan_id', 'saplarin_perencanaan_rka_nama_file', 'saplarin_perencanaan_rka_total_anggaran', 'saplarin_perencanaan_rka_status', 'saplarin_perencanaan_rka_tanggal_import'])
            ->orderByDesc('saplarin_perencanaan_rka_tanggal_import')
            ->limit(8)
            ->get();

        // ==========================================
        // PILIHAN TAHUN ANGGARAN
        // ==========================================

        $daftarTahun = DB::table('saplarin_perencanaan_rka')->select('saplarin_perencanaan_rka_tahun_anggaran')->distinct()->orderByDesc('saplarin_perencanaan_rka_tahun_anggaran')->pluck('saplarin_perencanaan_rka_tahun_anggaran');

        if (!$daftarTahun->contains($tahunAnggaran)) {
            $daftarTahun->prepend($tahunAnggaran);
        }

        return view('ModulPerencanaan.dashboard.index', compact('tahunAnggaran', 'daftarTahun', 'totalRKA', 'totalPagu', 'totalSubKegiatan', 'rkaMenungguVerifikasi', 'rkaTerverifikasi', 'rkaPerluPerbaikan', 'rkaDitolak', 'rkaBelumTerverifikasi', 'persentaseVerifikasi', 'paguTerverifikasi', 'statusRKA', 'rekapUnitKerja', 'rkaTerbaru'));
    }
}