<?php

namespace App\Http\Controllers\ModulPerencanaan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalisisAnggaranController extends Controller
{
    /**
     * Daftar unit kerja.
     */
    private function daftarUnitKerja(): array
    {
        return ['Dinas Kebudayaan', 'UPTD Museum Bali', 'UPTD Monumen Perjuangan Rakyat Bali', 'UPTD Taman Budaya'];
    }

    /**
     * Klasifikasi berdasarkan kode rekening SIPD.
     */
    private function klasifikasiBelanja($kode, $uraian): string
    {
        $kode = trim((string) $kode);
        $text = mb_strtolower((string) $uraian);

        /*
        |--------------------------------------------------------------------------
        | BELANJA OPERASI
        |--------------------------------------------------------------------------
        */

        if (str_starts_with($kode, '5.1.01')) {
            return 'Belanja Pegawai (Gaji dan Tunjangan)';
        }

        if (str_starts_with($kode, '5.1.02')) {
            if (preg_match('/perjalanan dinas/', $text)) {
                return 'Belanja Perjalanan Dinas';
            }

            if (preg_match('/makanan dan minuman|konsumsi/', $text)) {
                return 'Belanja Makanan dan Minuman';
            }

            if (preg_match('/rapat|meeting|pertemuan/', $text)) {
                return 'Belanja Rapat';
            }

            if (preg_match('/bahan bakar|bbm|pelumas/', $text)) {
                return 'Belanja BBM';
            }

            if (preg_match('/alat tulis kantor|atk|bahan cetak|kertas/', $text)) {
                return 'Belanja ATK dan Bahan Cetak';
            }

            if (preg_match('/pemeliharaan|perawatan/', $text)) {
                return 'Belanja Pemeliharaan';
            }

            if (preg_match('/sewa/', $text)) {
                return 'Belanja Sewa';
            }

            if (preg_match('/honorarium|honor/', $text)) {
                return 'Belanja Honorarium';
            }

            if (preg_match('/jasa/', $text)) {
                return 'Belanja Jasa';
            }

            return 'Belanja Barang dan Jasa Lainnya';
        }

        if (str_starts_with($kode, '5.1.03')) {
            return 'Belanja Bunga';
        }

        if (str_starts_with($kode, '5.1.04')) {
            return 'Belanja Subsidi';
        }

        if (str_starts_with($kode, '5.1.05')) {
            return 'Belanja Hibah';
        }

        if (str_starts_with($kode, '5.1.06')) {
            return 'Belanja Bantuan Sosial';
        }

        /*
        |--------------------------------------------------------------------------
        | BELANJA MODAL
        |--------------------------------------------------------------------------
        */

        if (str_starts_with($kode, '5.2.01')) {
            return 'Belanja Modal Tanah';
        }

        if (str_starts_with($kode, '5.2.02')) {
            return 'Belanja Modal Peralatan dan Mesin';
        }

        if (str_starts_with($kode, '5.2.03')) {
            return 'Belanja Modal Gedung dan Bangunan';
        }

        if (str_starts_with($kode, '5.2.04')) {
            return 'Belanja Modal Jalan, Jaringan dan Irigasi';
        }

        if (str_starts_with($kode, '5.2.05')) {
            return 'Belanja Modal Aset Tetap Lainnya';
        }

        if (str_starts_with($kode, '5.2.06')) {
            return 'Belanja Modal Aset Lainnya';
        }

        /*
        |--------------------------------------------------------------------------
        | BELANJA TIDAK TERDUGA
        |--------------------------------------------------------------------------
        */

        if (str_starts_with($kode, '5.3')) {
            return 'Belanja Tidak Terduga';
        }

        /*
        |--------------------------------------------------------------------------
        | BELANJA TRANSFER
        |--------------------------------------------------------------------------
        */

        if (str_starts_with($kode, '5.4')) {
            return 'Belanja Transfer';
        }

        return 'Rekening Belum Terklasifikasi';
    }

    public function index(Request $request)
    {
        $tahun = (int) $request->input('tahun', now()->year + 1);

        $unitKerja = $this->daftarUnitKerja();

        // Default: Semua Unit Kerja.
        $unitFilter = $request->input('unit_kerja', '');

        if ($unitFilter !== '' && !in_array($unitFilter, $unitKerja, true)) {
            $unitFilter = '';
        }

        /*
        |--------------------------------------------------------------------------
        | AMBIL RKA TERVERIFIKASI VERSI TERAKHIR
        |--------------------------------------------------------------------------
        */

        $versiTerakhir = DB::table('saplarin_perencanaan_rka')
            ->selectRaw(
                '
                saplarin_perencanaan_rka_unit_kerja AS unit_kerja,
                saplarin_perencanaan_rka_sub_kegiatan_id AS sub_kegiatan_id,
                saplarin_perencanaan_rka_tahun_anggaran AS tahun,
                MAX(saplarin_perencanaan_rka_urutan_versi) AS versi_terakhir
            ',
            )
            ->where('saplarin_perencanaan_rka_status', 'Terverifikasi')
            ->where('saplarin_perencanaan_rka_tahun_anggaran', $tahun)
            ->when($unitFilter !== '', function ($query) use ($unitFilter) {
                $query->where('saplarin_perencanaan_rka_unit_kerja', $unitFilter);
            })
            ->groupBy('saplarin_perencanaan_rka_unit_kerja', 'saplarin_perencanaan_rka_sub_kegiatan_id', 'saplarin_perencanaan_rka_tahun_anggaran');

        $rka = DB::table('saplarin_perencanaan_rka as r')
            ->joinSub($versiTerakhir, 'v', function ($join) {
                $join->on('v.unit_kerja', '=', 'r.saplarin_perencanaan_rka_unit_kerja')->on('v.sub_kegiatan_id', '=', 'r.saplarin_perencanaan_rka_sub_kegiatan_id')->on('v.tahun', '=', 'r.saplarin_perencanaan_rka_tahun_anggaran')->on('v.versi_terakhir', '=', 'r.saplarin_perencanaan_rka_urutan_versi');
            })
            ->leftJoin('saplarin_sub_kegiatan as sk', 'sk.sub_kegiatan_id', '=', 'r.saplarin_perencanaan_rka_sub_kegiatan_id')
            ->where('r.saplarin_perencanaan_rka_status', 'Terverifikasi')
            ->select(['r.saplarin_perencanaan_rka_id as id', 'r.saplarin_perencanaan_rka_unit_kerja as unit_kerja', 'r.saplarin_perencanaan_rka_sub_kegiatan_id as sub_kegiatan_id', 'r.saplarin_perencanaan_rka_total_anggaran as total_anggaran', 'r.saplarin_perencanaan_rka_versi as versi', 'r.saplarin_perencanaan_rka_urutan_versi as urutan_versi', 'sk.sub_kegiatan_kode', 'sk.sub_kegiatan_nama'])
            ->orderBy('r.saplarin_perencanaan_rka_unit_kerja')
            ->orderBy('sk.sub_kegiatan_kode')
            ->get();

        /*
        |--------------------------------------------------------------------------
        | AMBIL DETAIL REKENING
        |--------------------------------------------------------------------------
        */

        $rkaIds = $rka->pluck('id')->all();

        $details = DB::table('saplarin_perencanaan_rka_detail')
            ->whereIn('saplarin_perencanaan_rka_detail_rka_id', $rkaIds ?: [0])
            ->get()
            ->groupBy('saplarin_perencanaan_rka_detail_rka_id');

        /*
        |--------------------------------------------------------------------------
        | SUSUN DATA ANALISIS
        |--------------------------------------------------------------------------
        */

        $kategori = [];
        $subKegiatan = [];
        $totalAnggaran = 0;

        foreach ($rka as $dokumen) {
            $baris = collect($details->get($dokumen->id, []));

            /*
             * Ambil rekening, bukan komponen.
             */
            $rekening = $baris
                ->filter(function ($item) {
                    $kode = trim((string) $item->saplarin_perencanaan_rka_detail_kode_rekening);

                    $jenis = mb_strtolower(trim((string) $item->saplarin_perencanaan_rka_detail_jenis));

                    return $jenis !== 'komponen' && preg_match('/^\d+(?:\.\d+)+$/', $kode);
                })
                ->values();

            /*
             * Ambil rekening paling bawah (leaf).
             * Menghindari subtotal induk dihitung kembali.
             */
            $kodeRekening = $rekening->pluck('saplarin_perencanaan_rka_detail_kode_rekening')->all();

            $rekeningAkhir = $rekening->filter(function ($item) use ($kodeRekening) {
                $kode = trim((string) $item->saplarin_perencanaan_rka_detail_kode_rekening);

                foreach ($kodeRekening as $kodeLain) {
                    $kodeLain = trim((string) $kodeLain);

                    if ($kodeLain !== $kode && str_starts_with($kodeLain, $kode . '.')) {
                        return false;
                    }
                }

                return true;
            });

            foreach ($rekeningAkhir as $item) {
                $uraian = trim((string) $item->saplarin_perencanaan_rka_detail_uraian);

                $kode = trim((string) $item->saplarin_perencanaan_rka_detail_kode_rekening);

                $jumlah = (float) ($item->saplarin_perencanaan_rka_detail_jumlah ?? 0);

                if ($jumlah <= 0) {
                    continue;
                }

                $namaKategori = $this->klasifikasiBelanja($kode, $uraian);

                $namaUnit = $dokumen->unit_kerja;
                $subId = $dokumen->sub_kegiatan_id;

                $namaSub = $dokumen->sub_kegiatan_nama ?? 'Subkegiatan tidak ditemukan';

                $kodeSub = $dokumen->sub_kegiatan_kode ?? '-';

                // Identitas subkegiatan menyertakan unit kerja.
                $keySub = $namaUnit . '|' . $subId;

                $totalAnggaran += $jumlah;

                /*
                |--------------------------------------------------------------------------
                | DATA PER PORSI BELANJA
                |--------------------------------------------------------------------------
                */

                if (!isset($kategori[$namaKategori])) {
                    $kategori[$namaKategori] = [
                        'nama' => $namaKategori,
                        'total' => 0,
                        'persentase' => 0,
                        'sub_kegiatan' => [],
                    ];
                }

                $kategori[$namaKategori]['total'] += $jumlah;

                if (!isset($kategori[$namaKategori]['sub_kegiatan'][$keySub])) {
                    $kategori[$namaKategori]['sub_kegiatan'][$keySub] = [
                        'unit_kerja' => $namaUnit,
                        'kode' => $kodeSub,
                        'nama' => $namaSub,
                        'total' => 0,
                        'rekening' => [],
                    ];
                }

                $kategori[$namaKategori]['sub_kegiatan'][$keySub]['total'] += $jumlah;

                $keyRekening = $kode . '|' . $uraian;

                if (!isset($kategori[$namaKategori]['sub_kegiatan'][$keySub]['rekening'][$keyRekening])) {
                    $kategori[$namaKategori]['sub_kegiatan'][$keySub]['rekening'][$keyRekening] = [
                        'kode' => $kode,
                        'uraian' => $uraian,
                        'total' => 0,
                    ];
                }

                $kategori[$namaKategori]['sub_kegiatan'][$keySub]['rekening'][$keyRekening]['total'] += $jumlah;

                /*
                |--------------------------------------------------------------------------
                | DATA PER SUBKEGIATAN
                |--------------------------------------------------------------------------
                */

                if (!isset($subKegiatan[$keySub])) {
                    $subKegiatan[$keySub] = [
                        'unit_kerja' => $namaUnit,
                        'kode' => $kodeSub,
                        'nama' => $namaSub,
                        'total' => 0,
                        'persentase' => 0,
                        'kategori' => [],
                    ];
                }

                $subKegiatan[$keySub]['total'] += $jumlah;

                if (!isset($subKegiatan[$keySub]['kategori'][$namaKategori])) {
                    $subKegiatan[$keySub]['kategori'][$namaKategori] = [
                        'nama' => $namaKategori,
                        'total' => 0,
                        'rekening' => [],
                    ];
                }

                $subKegiatan[$keySub]['kategori'][$namaKategori]['total'] += $jumlah;

                if (!isset($subKegiatan[$keySub]['kategori'][$namaKategori]['rekening'][$keyRekening])) {
                    $subKegiatan[$keySub]['kategori'][$namaKategori]['rekening'][$keyRekening] = [
                        'kode' => $kode,
                        'uraian' => $uraian,
                        'total' => 0,
                    ];
                }

                $subKegiatan[$keySub]['kategori'][$namaKategori]['rekening'][$keyRekening]['total'] += $jumlah;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | FORMAT DATA DAN PERSENTASE
        |--------------------------------------------------------------------------
        */

        foreach ($kategori as &$dataKategori) {
            $dataKategori['persentase'] = $totalAnggaran > 0 ? ($dataKategori['total'] / $totalAnggaran) * 100 : 0;

            $dataKategori['sub_kegiatan'] = array_values($dataKategori['sub_kegiatan']);

            foreach ($dataKategori['sub_kegiatan'] as &$sub) {
                $sub['rekening'] = array_values($sub['rekening']);
            }

            unset($sub);
        }

        unset($dataKategori);

        foreach ($subKegiatan as &$sub) {
            $sub['persentase'] = $totalAnggaran > 0 ? ($sub['total'] / $totalAnggaran) * 100 : 0;

            $sub['kategori'] = array_values($sub['kategori']);

            foreach ($sub['kategori'] as &$dataKategori) {
                $dataKategori['rekening'] = array_values($dataKategori['rekening']);
            }

            unset($dataKategori);
        }

        unset($sub);

        /*
        |--------------------------------------------------------------------------
        | URUTKAN NOMINAL TERBESAR
        |--------------------------------------------------------------------------
        */

        uasort($kategori, function ($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        uasort($subKegiatan, function ($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        foreach ($kategori as &$dataKategori) {
            usort($dataKategori['sub_kegiatan'], function ($a, $b) {
                return $b['total'] <=> $a['total'];
            });
        }

        unset($dataKategori);

        /*
        |--------------------------------------------------------------------------
        | RINGKASAN
        |--------------------------------------------------------------------------
        */

        $totalDokumen = $rka->count();

        return view('ModulPerencanaan.analisis-anggaran.index', compact('tahun', 'unitKerja', 'unitFilter', 'kategori', 'subKegiatan', 'totalAnggaran', 'totalDokumen'));
    }
}