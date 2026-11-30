<?php

namespace App\Http\Controllers\ModulPerencanaan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PerencanaanTerverifikasiController extends Controller
{
    private function unitKerja(): array
    {
        return ['Dinas Kebudayaan', 'UPTD Museum Bali', 'UPTD Monumen Perjuangan Rakyat Bali', 'UPTD Taman Budaya'];
    }

    /**
     * Daftar perencanaan yang sudah terverifikasi.
     */
    public function index(Request $request)
    {
        $tahunDefault = (int) date('Y') + 1;
        $tahun = (int) $request->get('tahun', $tahunDefault);

        $unit = $request->get('unit_kerja');

        $query = DB::table('saplarin_perencanaan_rka as rka')->leftJoin('saplarin_sub_kegiatan as sub', 'sub.sub_kegiatan_id', '=', 'rka.saplarin_perencanaan_rka_sub_kegiatan_id')->where('rka.saplarin_perencanaan_rka_status', 'Terverifikasi')->where('rka.saplarin_perencanaan_rka_tahun_anggaran', $tahun);

        if ($unit && in_array($unit, $this->unitKerja(), true)) {
            $query->where('rka.saplarin_perencanaan_rka_unit_kerja', $unit);
        }

        $daftar = $query
            ->select(['rka.saplarin_perencanaan_rka_uid as uid', 'rka.saplarin_perencanaan_rka_unit_kerja as unit_kerja', 'rka.saplarin_perencanaan_rka_sub_kegiatan_id as sub_kegiatan_id', 'rka.saplarin_perencanaan_rka_tahun_anggaran as tahun_anggaran', 'rka.saplarin_perencanaan_rka_versi as versi', 'rka.saplarin_perencanaan_rka_urutan_versi as urutan_versi', 'rka.saplarin_perencanaan_rka_nama_file as nama_file', 'rka.saplarin_perencanaan_rka_total_anggaran as total_anggaran', 'rka.saplarin_perencanaan_rka_tanggal_import as tanggal_import', 'rka.saplarin_perencanaan_rka_tanggal_verifikasi as tanggal_verifikasi', 'sub.sub_kegiatan_kode', 'sub.sub_kegiatan_nama'])
            ->orderBy('rka.saplarin_perencanaan_rka_unit_kerja')
            ->orderBy('sub.sub_kegiatan_kode')
            ->orderByDesc('rka.saplarin_perencanaan_rka_urutan_versi')
            ->get();

        $totalDokumen = $daftar->count();

        $totalPagu = $daftar->sum('total_anggaran');

        $daftarTahun = DB::table('saplarin_perencanaan_rka')->where('saplarin_perencanaan_rka_status', 'Terverifikasi')->select('saplarin_perencanaan_rka_tahun_anggaran')->distinct()->orderByDesc('saplarin_perencanaan_rka_tahun_anggaran')->pluck('saplarin_perencanaan_rka_tahun_anggaran');

        if (!$daftarTahun->contains($tahun)) {
            $daftarTahun->prepend($tahun);
        }

        return view('ModulPerencanaan.terverifikasi.index', [
            'daftar' => $daftar,
            'unitKerja' => $this->unitKerja(),
            'unitTerpilih' => $unit,
            'tahun' => $tahun,
            'daftarTahun' => $daftarTahun,
            'totalDokumen' => $totalDokumen,
            'totalPagu' => $totalPagu,
        ]);
    }

    /**
     * Detail rincian perencanaan terverifikasi.
     */
    public function show(string $uid)
    {
        $rka = DB::table('saplarin_perencanaan_rka')->where('saplarin_perencanaan_rka_uid', $uid)->where('saplarin_perencanaan_rka_status', 'Terverifikasi')->first();

        abort_if(!$rka, 404, 'Dokumen perencanaan terverifikasi tidak ditemukan.');

        $subKegiatan = DB::table('saplarin_sub_kegiatan')->where('sub_kegiatan_id', $rka->saplarin_perencanaan_rka_sub_kegiatan_id)->first();

        $detail = DB::table('saplarin_perencanaan_rka_detail')->where('saplarin_perencanaan_rka_detail_rka_id', $rka->saplarin_perencanaan_rka_id)->orderBy('saplarin_perencanaan_rka_detail_urutan')->get();

        return view('ModulPerencanaan.terverifikasi.show', [
            'rka' => $rka,
            'subKegiatan' => $subKegiatan,
            'detail' => $detail,
        ]);
    }
}