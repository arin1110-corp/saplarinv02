<?php

namespace App\Http\Controllers\ModulPerencanaan;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalisisAnggaranController extends Controller
{
    private function unitKerja(): array
    {
        return ['Dinas Kebudayaan', 'UPTD Museum Bali', 'UPTD Monumen Perjuangan Rakyat Bali', 'UPTD Taman Budaya'];
    }

    private function klasifikasi(string $uraian): string
    {
        $text = mb_strtolower($uraian);

        if (preg_match('/bbm|bahan bakar|pelumas/', $text)) {
            return 'Belanja BBM';
        }

        if (preg_match('/rapat|paket meeting|pertemuan/', $text)) {
            return 'Belanja Rapat';
        }

        if (preg_match('/perjalanan dinas/', $text)) {
            return 'Belanja Perjalanan Dinas';
        }

        if (preg_match('/alat tulis kantor|atk|bahan cetak|kertas|alat\/bahan/', $text)) {
            return 'Belanja ATK dan Bahan Cetak';
        }

        if (preg_match('/pemeliharaan|perawatan/', $text)) {
            return 'Belanja Pemeliharaan';
        }

        if (preg_match('/honorarium|honor/', $text)) {
            return 'Belanja Honorarium';
        }

        if (preg_match('/sewa/', $text)) {
            return 'Belanja Sewa';
        }

        if (preg_match('/makanan dan minuman/', $text)) {
            return 'Belanja Makanan dan Minuman';
        }

        if (preg_match('/jasa/', $text)) {
            return 'Belanja Jasa';
        }

        if (preg_match('/modal/', $text)) {
            return 'Belanja Modal';
        }

        return 'Lainnya';
    }

    public function index(Request $request)
    {
        $tahun = (int) $request->input('tahun', now()->year + 1);
        $unitFilter = $request->input('unit_kerja');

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
            ->groupBy('saplarin_perencanaan_rka_unit_kerja', 'saplarin_perencanaan_rka_sub_kegiatan_id', 'saplarin_perencanaan_rka_tahun_anggaran');

        $rka = DB::table('saplarin_perencanaan_rka as r')
            ->joinSub($versiTerakhir, 'v', function ($join) {
                $join->on('v.unit_kerja', '=', 'r.saplarin_perencanaan_rka_unit_kerja')->on('v.sub_kegiatan_id', '=', 'r.saplarin_perencanaan_rka_sub_kegiatan_id')->on('v.tahun', '=', 'r.saplarin_perencanaan_rka_tahun_anggaran')->on('v.versi_terakhir', '=', 'r.saplarin_perencanaan_rka_urutan_versi');
            })
            ->leftJoin('saplarin_sub_kegiatan as sk', 'sk.sub_kegiatan_id', '=', 'r.saplarin_perencanaan_rka_sub_kegiatan_id')
            ->where('r.saplarin_perencanaan_rka_status', 'Terverifikasi')
            ->when($unitFilter, function ($query) use ($unitFilter) {
                $query->where('r.saplarin_perencanaan_rka_unit_kerja', $unitFilter);
            })
            ->select(['r.saplarin_perencanaan_rka_id as id', 'r.saplarin_perencanaan_rka_unit_kerja as unit_kerja', 'r.saplarin_perencanaan_rka_sub_kegiatan_id as sub_kegiatan_id', 'r.saplarin_perencanaan_rka_total_anggaran as total_anggaran', 'r.saplarin_perencanaan_rka_versi as versi', 'r.saplarin_perencanaan_rka_urutan_versi as urutan_versi', 'sk.sub_kegiatan_kode', 'sk.sub_kegiatan_nama'])
            ->orderBy('r.saplarin_perencanaan_rka_unit_kerja')
            ->get();

        $rkaIds = $rka->pluck('id')->all();

        /*
        |--------------------------------------------------------------------------
        | AMBIL DETAIL REKENING
        |--------------------------------------------------------------------------
        */

        $details = DB::table('saplarin_perencanaan_rka_detail')
            ->whereIn('saplarin_perencanaan_rka_detail_rka_id', $rkaIds ?: [0])
            ->get()
            ->groupBy('saplarin_perencanaan_rka_detail_rka_id');

        /*
        |--------------------------------------------------------------------------
        | SIAPKAN DATA ANALISIS
        |--------------------------------------------------------------------------
        */

        $analisisSubKegiatan = [];
        $analisisPorsi = [];
        $analisisKategori = [];
        $analisisUnit = [];

        $totalAnggaran = 0;
        $jumlahSubKegiatan = 0;
        $jumlahPorsi = 0;

        $subKegiatanTerhitung = [];
        $porsiTerhitung = [];

        foreach ($rka as $dokumen) {
            $baris = collect($details->get($dokumen->id, []));

            // Ambil baris rekening, bukan baris komponen.
            $rekening = $baris
                ->filter(function ($item) {
                $kode = trim((string) $item->saplarin_perencanaan_rka_detail_kode_rekening);
                    $jenis = mb_strtolower(trim((string) $item->saplarin_perencanaan_rka_detail_jenis));

                    return $jenis !== 'komponen' && preg_match('/^\d+(?:\.\d+)+$/', $kode);
                })
                ->values();

            // Ambil rekening paling bawah agar subtotal induk tidak dihitung ulang.
            $kodeRekening = $rekening->pluck('saplarin_perencanaan_rka_detail_kode_rekening')->map(fn($kode) => trim((string) $kode))->all();

            $rekeningAkhir = $rekening->filter(function ($item) use ($kodeRekening) {
                $kode = trim((string) $item->saplarin_perencanaan_rka_detail_kode_rekening);

                foreach ($kodeRekening as $kodeLain) {
                    if ($kodeLain !== $kode && str_starts_with($kodeLain, $kode . '.')) {
                        return false;
                    }
                }

                return true;
            });

            $subKey = $dokumen->unit_kerja . '|' . $dokumen->sub_kegiatan_id;

            if (!isset($subKegiatanTerhitung[$subKey])) {
                $subKegiatanTerhitung[$subKey] = true;
                $jumlahSubKegiatan++;
            }

            foreach ($rekeningAkhir as $item) {
                $kode = trim((string) $item->saplarin_perencanaan_rka_detail_kode_rekening);
                $uraian = trim((string) $item->saplarin_perencanaan_rka_detail_uraian);
                $jumlah = (float) ($item->saplarin_perencanaan_rka_detail_jumlah ?? 0);

                if ($jumlah <= 0) {
                    continue;
                }

                $kategori = $this->klasifikasi($uraian);
                $totalAnggaran += $jumlah;

                // Rekap jumlah porsi berdasarkan kode rekening lengkap.
                if (!isset($porsiTerhitung[$kode])) {
                    $porsiTerhitung[$kode] = true;
                    $jumlahPorsi++;
                }

                // Rekap per unit kerja.
                if (!isset($analisisUnit[$dokumen->unit_kerja])) {
                    $analisisUnit[$dokumen->unit_kerja] = [
                        'total' => 0,
                        'dokumen' => 0,
                    ];
                }

                $analisisUnit[$dokumen->unit_kerja]['total'] += $jumlah;

                // Rekap kategori global.
                if (!isset($analisisKategori[$kategori])) {
                    $analisisKategori[$kategori] = [
                        'nama' => $kategori,
                        'total' => 0,
                    ];
                }

                $analisisKategori[$kategori]['total'] += $jumlah;

                // Rekap per subkegiatan.
                if (!isset($analisisSubKegiatan[$subKey])) {
                    $analisisSubKegiatan[$subKey] = [
                        'unit' => $dokumen->unit_kerja,
                        'kode' => $dokumen->sub_kegiatan_kode ?? '-',
                        'nama' => $dokumen->sub_kegiatan_nama ?? '-',
                        'total' => 0,
                        'rekening' => [],
                    ];
                }

                $analisisSubKegiatan[$subKey]['total'] += $jumlah;

                $rekeningKey = $kode . '|' . $uraian;

                if (!isset($analisisSubKegiatan[$subKey]['rekening'][$rekeningKey])) {
                    $analisisSubKegiatan[$subKey]['rekening'][$rekeningKey] = [
                        'kode' => $kode,
                        'uraian' => $uraian,
                        'kategori' => $kategori,
                        'total' => 0,
                    ];
                }

                $analisisSubKegiatan[$subKey]['rekening'][$rekeningKey]['total'] += $jumlah;

                // Rekap per porsi belanja / kode rekening lengkap.
                if (!isset($analisisPorsi[$kode])) {
                    $analisisPorsi[$kode] = [
                        'kode' => $kode,
                        'uraian' => $uraian,
                        'kategori' => $kategori,
                        'total' => 0,
                        'sub_kegiatan' => [],
                    ];
                }

                $analisisPorsi[$kode]['total'] += $jumlah;

                if (!isset($analisisPorsi[$kode]['sub_kegiatan'][$subKey])) {
                    $analisisPorsi[$kode]['sub_kegiatan'][$subKey] = [
                        'unit' => $dokumen->unit_kerja,
                        'kode' => $dokumen->sub_kegiatan_kode ?? '-',
                        'nama' => $dokumen->sub_kegiatan_nama ?? '-',
                        'total' => 0,
                    ];
                }

                $analisisPorsi[$kode]['sub_kegiatan'][$subKey]['total'] += $jumlah;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | FORMAT DATA
        |--------------------------------------------------------------------------
        */

        foreach ($analisisUnit as $unit => &$data) {
            $data['dokumen'] = $rka->where('unit_kerja', $unit)->count();
        }
        unset($data);

        foreach ($analisisSubKegiatan as &$sub) {
            $sub['persentase'] = $totalAnggaran > 0 ? ($sub['total'] / $totalAnggaran) * 100 : 0;

            $sub['rekening'] = array_values($sub['rekening']);
        }
        unset($sub);

        foreach ($analisisPorsi as &$porsi) {
            $porsi['persentase'] = $totalAnggaran > 0 ? ($porsi['total'] / $totalAnggaran) * 100 : 0;

            $porsi['sub_kegiatan'] = array_values($porsi['sub_kegiatan']);
        }
        unset($porsi);

        foreach ($analisisKategori as &$kategori) {
            $kategori['persentase'] = $totalAnggaran > 0 ? ($kategori['total'] / $totalAnggaran) * 100 : 0;
        }
        unset($kategori);

        usort($analisisSubKegiatan, fn($a, $b) => $b['total'] <=> $a['total']);
        usort($analisisPorsi, fn($a, $b) => $b['total'] <=> $a['total']);

        uasort($analisisKategori, fn($a, $b) => $b['total'] <=> $a['total']);

        $totalDokumen = $rka->count();

        $unitKerja = $this->unitKerja();

        return view('ModulPerencanaan.analisis-anggaran.index', compact('tahun', 'unitFilter', 'unitKerja', 'analisisUnit', 'analisisSubKegiatan', 'analisisPorsi', 'analisisKategori', 'totalAnggaran', 'totalDokumen', 'jumlahSubKegiatan', 'jumlahPorsi'));
    }
}
