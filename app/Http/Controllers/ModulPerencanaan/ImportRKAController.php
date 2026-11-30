<?php namespace App\Http\Controllers\ModulPerencanaan;

use App\Http\Controllers\Controller;
use App\Models\ModulPerencanaan\RKA;
use App\Services\ModulPerencanaan\RKAParserService;
use App\Services\ArinDriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ImportRKAController extends Controller
{
    protected RKAParserService $parser;

    public function __construct(RKAParserService $parser)
    {
        $this->parser = $parser;
    }

    /**
     * Daftar Unit Kerja
     */
    private function unitKerja(): array
    {
        return ['Dinas Kebudayaan', 'UPTD Museum Bali', 'UPTD Monumen Perjuangan Rakyat Bali', 'UPTD Taman Budaya'];
    }

    /**
     * Form Import RKA
     */
    public function create()
    {
        $subKegiatan = DB::table('saplarin_sub_kegiatan')
            ->orderBy('sub_kegiatan_kode')
            ->get(['sub_kegiatan_id', 'sub_kegiatan_kode', 'sub_kegiatan_nama']);

        return view('ModulPerencanaan.rka.create', [
            'unitKerja' => $this->unitKerja(),
            'subKegiatan' => $subKegiatan,
        ]);
    }

    /**
     * =========================================================
     * IMPORT RKA BARU
     * =========================================================
     */
    public function store(Request $request, ArinDriveService $arinDrive)
    {
        /*
        |--------------------------------------------------------------------------
        | VALIDASI INPUT
        |--------------------------------------------------------------------------
        */

        $request->validate([
            'unit_kerja' => 'required|string|max:255',
            'sub_kegiatan_id' => 'required|integer',
            'tahun_anggaran' => 'required|integer|min:2020|max:2100',
            'versi' => 'required|string|max:100',
            'urutan_versi' => 'required|integer|min:1',
            'file_rka' => 'required|file|mimes:pdf|max:20480',
        ]);

        $file = $request->file('file_rka');

        /*
        |--------------------------------------------------------------------------
        | PEMETAAN FOLDER ARINDRIVE
        |--------------------------------------------------------------------------
        */

        $folderMapping = [
            'Dinas Kebudayaan' => 'rka-disbud',
            'UPTD Museum Bali' => 'rka-mb',
            'UPTD Monumen Perjuangan Rakyat Bali' => 'rka-mprb',
            'UPTD Taman Budaya' => 'rka-tb',
        ];

        $folderPrefix = $folderMapping[$request->unit_kerja] ?? null;

        if (!$folderPrefix) {
            return back()
                ->withInput()
                ->withErrors([
                    'unit_kerja' => 'Folder ArinDrive untuk Unit Kerja ini belum dikonfigurasi.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | AMBIL MASTER SUB KEGIATAN
        |--------------------------------------------------------------------------
        */

        $subKegiatan = DB::table('saplarin_sub_kegiatan')->where('sub_kegiatan_id', $request->sub_kegiatan_id)->first();

        if (!$subKegiatan) {
            return back()
                ->withInput()
                ->withErrors([
                    'sub_kegiatan_id' => 'Sub Kegiatan tidak ditemukan.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | CEK DUPLIKASI RKA
        |--------------------------------------------------------------------------
        */

        $duplikat = RKA::where('saplarin_perencanaan_rka_unit_kerja', $request->unit_kerja)->where('saplarin_perencanaan_rka_sub_kegiatan_id', $request->sub_kegiatan_id)->where('saplarin_perencanaan_rka_tahun_anggaran', $request->tahun_anggaran)->where('saplarin_perencanaan_rka_urutan_versi', $request->urutan_versi)->exists();

        if ($duplikat) {
            return back()
                ->withInput()
                ->withErrors([
                    'file_rka' => 'RKA dengan unit kerja, sub kegiatan, tahun anggaran, dan urutan versi tersebut sudah pernah diimpor.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | PARSING PDF
        |--------------------------------------------------------------------------
        */

        try {
            $hasil = $this->parser->parse($file->getRealPath());
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors([
                    'file_rka' => 'PDF gagal dibaca: ' . $e->getMessage(),
                ]);
        }

        if (empty($hasil['detail'])) {
            return back()
                ->withInput()
                ->withErrors([
                    'file_rka' => 'Tidak ditemukan rincian belanja pada PDF RKA.',
                ]);
        }

        if (empty($hasil['total_anggaran']) || $hasil['total_anggaran'] <= 0) {
            return back()
                ->withInput()
                ->withErrors([
                    'file_rka' => 'Total anggaran tidak berhasil dibaca dari PDF.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI TAHUN ANGGARAN
        |--------------------------------------------------------------------------
        */

        $tahunPDF = $hasil['metadata']['tahun_anggaran'] ?? null;

        if ($tahunPDF && (int) $tahunPDF !== (int) $request->tahun_anggaran) {
            return back()
                ->withInput()
                ->withErrors([
                    'file_rka' => "Tahun anggaran PDF ({$tahunPDF}) tidak sesuai dengan pilihan.",
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI KODE SUB KEGIATAN
        |--------------------------------------------------------------------------
        */

        $kodeMaster = trim($subKegiatan->sub_kegiatan_kode);
        $kodePDF = trim($hasil['metadata']['kode_sub_kegiatan'] ?? '');

        if ($kodePDF && $kodePDF !== $kodeMaster) {
            return back()
                ->withInput()
                ->withErrors([
                    'file_rka' => "Kode Sub Kegiatan PDF ({$kodePDF}) tidak sesuai dengan master ({$kodeMaster}).",
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | GENERATE UID RKA
        |--------------------------------------------------------------------------
        */

        $rkaUid = (string) Str::uuid();

        /*
        |--------------------------------------------------------------------------
        | GENERATE NAMA FILE
        |--------------------------------------------------------------------------
        */

        $namaFile = $kodeMaster . ' - ' . trim($subKegiatan->sub_kegiatan_nama) . '.pdf';

        $namaFile = preg_replace('/[\/\\\\:*?"<>|]/u', '-', $namaFile);
        $namaFile = preg_replace('/\s+/', ' ', $namaFile);
        $namaFile = trim($namaFile);

        /*
        |--------------------------------------------------------------------------
        | NORMALISASI DETAIL RKA
        |--------------------------------------------------------------------------
        */

        $detailRKA = $this->normalizeDetails($hasil['detail']);

        /*
        |--------------------------------------------------------------------------
        | UPLOAD PDF KE ARINDRIVE
        |--------------------------------------------------------------------------
        */

        try {
            $driveUrl = $arinDrive->upload($file, $folderPrefix, $namaFile, $rkaUid);
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors([
                    'file_rka' => 'Upload ke ArinDrive gagal: ' . $e->getMessage(),
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | SIMPAN HEADER DAN DETAIL KE DATABASE
        |--------------------------------------------------------------------------
        */

        try {
            DB::transaction(function () use ($request, $hasil, $detailRKA, $rkaUid, $namaFile, $driveUrl) {
                $rka = RKA::create([
                    'saplarin_perencanaan_rka_uid' => $rkaUid,

                    'saplarin_perencanaan_rka_unit_kerja' => $request->unit_kerja,

                    'saplarin_perencanaan_rka_sub_kegiatan_id' => $request->sub_kegiatan_id,

                    'saplarin_perencanaan_rka_tahun_anggaran' => $request->tahun_anggaran,

                    'saplarin_perencanaan_rka_versi' => $request->versi,

                    'saplarin_perencanaan_rka_urutan_versi' => $request->urutan_versi,

                    'saplarin_perencanaan_rka_nama_file' => $namaFile,

                    // Simpan URL ArinDrive.
                    'saplarin_perencanaan_rka_file_path' => $driveUrl,

                    'saplarin_perencanaan_rka_metadata' => $hasil['metadata'] ?? [],

                    // Mengambil total akhir dari PDF.
                    'saplarin_perencanaan_rka_total_anggaran' => (float) $hasil['total_anggaran'],

                    'saplarin_perencanaan_rka_status' => 'Menunggu Verifikasi',

                    'saplarin_perencanaan_rka_import_user_id' => session('perencanaan_user_id'),

                    'saplarin_perencanaan_rka_import_user_uid' => session('pegawai_id'),

                    'saplarin_perencanaan_rka_tanggal_import' => now(),
                ]);

                foreach ($detailRKA as $detail) {
                    $rka->detail()->create($detail);
                }
            });
        } catch (Throwable $e) {
            report($e);

            // Hapus file Drive jika database gagal.
            try {
                $arinDrive->delete($rkaUid);
            } catch (Throwable $deleteError) {
                report($deleteError);
            }

            return back()
                ->withInput()
                ->withErrors([
                    'file_rka' => 'Gagal menyimpan data RKA: ' . $e->getMessage(),
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | SELESAI IMPORT
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('perencanaan.rka.index')
            ->with('success', 'RKA berhasil diimpor dan PDF berhasil disimpan ke ArinDrive: ' . $namaFile);
    }

    /**
     * =========================================================
     * PARSING ULANG RKA LAMA
     * =========================================================
     *
     * Memperbarui detail dari PDF yang diunggah.
     * Tidak membuat header RKA baru.
     * Tidak mengunggah ulang PDF ke ArinDrive.
     */
    public function reparse(Request $request, string $uid)
    {
        /*
        |--------------------------------------------------------------------------
        | VALIDASI FILE
        |--------------------------------------------------------------------------
        */

        $request->validate([
            'file_rka' => 'required|file|mimes:pdf|max:20480',
        ]);

        $rka = RKA::where('saplarin_perencanaan_rka_uid', $uid)->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | CEK STATUS
        |--------------------------------------------------------------------------
        */

        $status = $rka->saplarin_perencanaan_rka_status;

        if (in_array($status, ['Terverifikasi', 'Ditolak'])) {
            return back()->withErrors([
                'file_rka' => 'RKA yang sudah terverifikasi atau ditolak tidak dapat diparsing ulang.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | PARSING PDF TERBARU
        |--------------------------------------------------------------------------
        */

        try {
            $hasil = $this->parser->parse($request->file('file_rka')->getRealPath());
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'file_rka' => 'Parsing ulang gagal: ' . $e->getMessage(),
            ]);
        }

        if (empty($hasil['detail'])) {
            return back()->withErrors([
                'file_rka' => 'Tidak ditemukan rincian belanja pada PDF.',
            ]);
        }

        if (empty($hasil['total_anggaran']) || $hasil['total_anggaran'] <= 0) {
            return back()->withErrors([
                'file_rka' => 'Total anggaran PDF tidak berhasil dibaca.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI TAHUN ANGGARAN
        |--------------------------------------------------------------------------
        */

        $tahunPDF = $hasil['metadata']['tahun_anggaran'] ?? null;

        if ($tahunPDF && (int) $tahunPDF !== (int) $rka->saplarin_perencanaan_rka_tahun_anggaran) {
            return back()->withErrors([
                'file_rka' => 'Tahun anggaran PDF tidak sesuai dengan RKA.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDASI SUB KEGIATAN
        |--------------------------------------------------------------------------
        */

        $subKegiatan = DB::table('saplarin_sub_kegiatan')->where('sub_kegiatan_id', $rka->saplarin_perencanaan_rka_sub_kegiatan_id)->first();

        $kodePDF = trim($hasil['metadata']['kode_sub_kegiatan'] ?? '');
        $kodeMaster = trim($subKegiatan->sub_kegiatan_kode ?? '');

        if ($kodePDF && $kodeMaster && $kodePDF !== $kodeMaster) {
            return back()->withErrors([
                'file_rka' => 'Kode sub kegiatan PDF tidak sesuai dengan RKA.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | NORMALISASI DETAIL BARU
        |--------------------------------------------------------------------------
        */

        $detailRKA = $this->normalizeDetails($hasil['detail']);

        /*
        |--------------------------------------------------------------------------
        | UPDATE DETAIL DAN HEADER
        |--------------------------------------------------------------------------
        */

        try {
            DB::transaction(function () use ($rka, $hasil, $detailRKA) {
                $lockedRKA = RKA::where('saplarin_perencanaan_rka_id', $rka->saplarin_perencanaan_rka_id)->lockForUpdate()->firstOrFail();

                // Periksa kembali status setelah mendapatkan lock.
                if (in_array($lockedRKA->saplarin_perencanaan_rka_status, ['Terverifikasi', 'Ditolak'])) {
                    throw new RuntimeException('Status RKA sudah final dan tidak dapat diparsing ulang.');
                }

                // Hapus detail lama.
                $lockedRKA->detail()->delete();

                // Simpan detail hasil parsing terbaru.
                foreach ($detailRKA as $detail) {
                    $lockedRKA->detail()->create($detail);
                }

                // Perbarui metadata dan total PDF.
                $lockedRKA->saplarin_perencanaan_rka_metadata = $hasil['metadata'] ?? [];

                $lockedRKA->saplarin_perencanaan_rka_total_anggaran = (float) $hasil['total_anggaran'];

                $lockedRKA->save();
            });
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'file_rka' => 'Gagal memperbarui hasil parsing: ' . $e->getMessage(),
            ]);
        }

        return redirect()->route('perencanaan.rka.show', $uid)->with('success', 'Parsing ulang berhasil. Detail RKA telah diperbarui tanpa membuat dokumen baru.');
    }

    /**
     * =========================================================
     * NORMALISASI DETAIL RKA
     * =========================================================
     *
     * Digunakan bersama oleh import baru dan parsing ulang.
     */
    private function normalizeDetails(array $details): array
    {
        $result = [];

        foreach ($details as $index => $item) {
            $result[] = [
                'saplarin_perencanaan_rka_detail_kode_rekening' => $item['kode_rekening'] ?? null,

                'saplarin_perencanaan_rka_detail_uraian' => $item['uraian'] ?? '',

                'saplarin_perencanaan_rka_detail_jenis' => $item['jenis'] ?? 'rekening',

                'saplarin_perencanaan_rka_detail_koefisien' => $this->numericValue($item['koefisien'] ?? 0),

                'saplarin_perencanaan_rka_detail_satuan' => $item['satuan'] ?? null,

                'saplarin_perencanaan_rka_detail_volume' => $this->numericValue($item['volume'] ?? 0),

                'saplarin_perencanaan_rka_detail_harga' => $this->numericValue($item['harga'] ?? 0),

                'saplarin_perencanaan_rka_detail_ppn' => $this->numericValue($item['ppn'] ?? 0),

                'saplarin_perencanaan_rka_detail_jumlah' => $this->numericValue($item['jumlah'] ?? 0),

                'saplarin_perencanaan_rka_detail_spesifikasi' => $item['spesifikasi'] ?? null,

                'saplarin_perencanaan_rka_detail_urutan' => $item['urutan'] ?? $index + 1,
            ];
        }

        return $result;
    }

    /**
     * =========================================================
     * NORMALISASI ANGKA
     * =========================================================
     */
    private function numericValue($value): float
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        return 0;
    }
}