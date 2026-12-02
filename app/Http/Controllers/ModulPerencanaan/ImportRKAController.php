<?php

namespace App\Http\Controllers\ModulPerencanaan;

use App\Http\Controllers\Controller;
use App\Models\ModulPerencanaan\RKA;
use App\Services\ModulPerencanaan\RKAParserService;
use App\Services\ModulPerencanaan\RKAExcelParserService;
use App\Services\ArinDriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ImportRKAController extends Controller
{
    protected RKAParserService $parser;
    protected RKAExcelParserService $excelParser;

    public function __construct(
        RKAParserService $parser,
        RKAExcelParserService $excelParser
    ) {
        $this->parser = $parser;
        $this->excelParser = $excelParser;
    }

    /**
     * DAFTAR UNIT KERJA
     */
    private function unitKerja(): array
    {
        return [
            'Dinas Kebudayaan',
            'UPTD Museum Bali',
            'UPTD Monumen Perjuangan Rakyat Bali',
            'UPTD Taman Budaya',
        ];
    }

    /**
     * FORM IMPORT RKA
     */
    public function create()
    {
        $subKegiatan = DB::table('saplarin_sub_kegiatan')
            ->orderBy('sub_kegiatan_kode')
            ->get([
                'sub_kegiatan_id',
                'sub_kegiatan_kode',
                'sub_kegiatan_nama',
            ]);

        return view('ModulPerencanaan.rka.create', [
            'unitKerja' => $this->unitKerja(),
            'subKegiatan' => $subKegiatan,
        ]);
    }

    /**
     * PEMETAAN FOLDER ARINDRIVE
     */
    private function folderMapping(): array
    {
        return [
            'Dinas Kebudayaan' => 'rka-disbud',
            'UPTD Museum Bali' => 'rka-mb',
            'UPTD Monumen Perjuangan Rakyat Bali' => 'rka-mprb',
            'UPTD Taman Budaya' => 'rka-tb',
        ];
    }

    /**
     * PARSING OTOMATIS PDF / EXCEL
     */
    private function parseFile($file): array
    {
        $extension = strtolower(
            $file->getClientOriginalExtension()
        );

        if (in_array($extension, ['xlsx', 'xls'], true)) {
            return $this->excelParser->parse(
                $file->getRealPath()
            );
        }

        if ($extension === 'pdf') {
            return $this->parser->parse(
                $file->getRealPath()
            );
        }

        throw new RuntimeException(
            'Format file tidak didukung. Gunakan PDF, XLS, atau XLSX.'
        );
    }

    /**
     * GENERATE NAMA FILE
     */
    private function generateFileName(
        string $kode,
        string $nama,
        string $extension
    ): string {
        $namaFile = $kode . ' - ' . $nama . '.' . $extension;

        $namaFile = preg_replace(
            '/[\/\\\\:*?"<>|]/u',
            '-',
            $namaFile
        );

        $namaFile = preg_replace('/\s+/u', ' ', $namaFile);

        return trim($namaFile);
    }

    /**
     * VALIDASI HASIL PARSING
     */
    private function validateParsedResult(array $hasil): void
    {
        if (empty($hasil['detail'])) {
            throw new RuntimeException(
                'Tidak ditemukan rincian belanja dalam file RKA.'
            );
        }

        if (
            !isset($hasil['total_anggaran']) ||
            (float) $hasil['total_anggaran'] <= 0
        ) {
            throw new RuntimeException(
                'Total anggaran tidak berhasil dibaca dari file RKA.'
            );
        }
    }

    /**
     * VALIDASI TAHUN ANGGARAN
     */
    private function validateYear(
        array $hasil,
        int $tahunAnggaran
    ): void {
        $tahunFile = $hasil['metadata']['tahun_anggaran'] ?? null;

        if (
            $tahunFile &&
            (int) $tahunFile !== $tahunAnggaran
        ) {
            throw new RuntimeException(
                "Tahun anggaran file ({$tahunFile}) tidak sesuai dengan pilihan ({$tahunAnggaran})."
            );
        }
    }

    /**
     * VALIDASI KODE SUB KEGIATAN
     */
    private function validateSubKegiatan(
        array $hasil,
        string $kodeMaster
    ): void {
        $kodeFile = trim(
            $hasil['metadata']['kode_sub_kegiatan'] ?? ''
        );

        $kodeMaster = trim($kodeMaster);

        if (
            $kodeFile !== '' &&
            $kodeMaster !== '' &&
            $kodeFile !== $kodeMaster
        ) {
            throw new RuntimeException(
                "Kode sub kegiatan file ({$kodeFile}) tidak sesuai dengan master ({$kodeMaster})."
            );
        }
    }

    /**
     * =========================================================
     * IMPORT RKA BARU
     * =========================================================
     */
    public function store(
        Request $request,
        ArinDriveService $arinDrive
    ) {
        $request->validate([
            'unit_kerja' => 'required|string|max:255',
            'sub_kegiatan_id' => 'required|integer',
            'tahun_anggaran' => 'required|integer|min:2020|max:2100',
            'versi' => 'required|string|max:100',
            'urutan_versi' => 'required|integer|min:1',
            'file_rka' => 'required|file|mimes:pdf,xlsx,xls|max:20480',
        ]);

        $file = $request->file('file_rka');

        /*
        |--------------------------------------------------------------------------
        | VALIDASI UNIT KERJA
        |--------------------------------------------------------------------------
        */

        $folderPrefix = $this->folderMapping()[$request->unit_kerja] ?? null;

        if (!$folderPrefix) {
            return back()
                ->withInput()
                ->withErrors([
                    'unit_kerja' => 'Folder ArinDrive untuk Unit Kerja ini belum dikonfigurasi.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | MASTER SUB KEGIATAN
        |--------------------------------------------------------------------------
        */

        $subKegiatan = DB::table('saplarin_sub_kegiatan')
            ->where(
                'sub_kegiatan_id',
                $request->sub_kegiatan_id
            )
            ->first();

        if (!$subKegiatan) {
            return back()
                ->withInput()
                ->withErrors([
                    'sub_kegiatan_id' => 'Sub Kegiatan tidak ditemukan.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | CEK DUPLIKASI
        |--------------------------------------------------------------------------
        */

        $duplikat = RKA::where(
            'saplarin_perencanaan_rka_unit_kerja',
            $request->unit_kerja
        )
            ->where(
                'saplarin_perencanaan_rka_sub_kegiatan_id',
                $request->sub_kegiatan_id
            )
            ->where(
                'saplarin_perencanaan_rka_tahun_anggaran',
                $request->tahun_anggaran
            )
            ->where(
                'saplarin_perencanaan_rka_urutan_versi',
                $request->urutan_versi
            )
            ->exists();

        if ($duplikat) {
            return back()
                ->withInput()
                ->withErrors([
                    'file_rka' => 'RKA dengan unit kerja, sub kegiatan, tahun anggaran, dan urutan versi tersebut sudah pernah diimpor.',
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | PARSING PDF / EXCEL
        |--------------------------------------------------------------------------
        */

        try {
            $hasil = $this->parseFile($file);

            $this->validateParsedResult($hasil);

            $this->validateYear(
                $hasil,
                (int) $request->tahun_anggaran
            );

            $this->validateSubKegiatan(
                $hasil,
                $subKegiatan->sub_kegiatan_kode
            );
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors([
                'file_rka' => 'File RKA gagal diproses: ' . $e->getMessage(),
                ]);
        }

        /*
        |--------------------------------------------------------------------------
        | GENERATE UID DAN NAMA FILE
        |--------------------------------------------------------------------------
        */

        $rkaUid = (string) Str::uuid();

        $extension = strtolower(
            $file->getClientOriginalExtension()
        );

        $namaFile = $this->generateFileName(
            $subKegiatan->sub_kegiatan_kode,
            $subKegiatan->sub_kegiatan_nama,
            $extension
        );

        /*
        |--------------------------------------------------------------------------
        | NORMALISASI DETAIL
        |--------------------------------------------------------------------------
        */

        $detailRKA = $this->normalizeDetails(
            $hasil['detail']
        );

        /*
        |--------------------------------------------------------------------------
        | UPLOAD KE ARINDRIVE
        |--------------------------------------------------------------------------
        */

        try {
            $driveUrl = $arinDrive->upload(
                $file,
                $folderPrefix,
                $namaFile,
                $rkaUid
            );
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
        | SIMPAN DATABASE
        |--------------------------------------------------------------------------
        */

        try {
            DB::transaction(function () use (
                $request,
                $hasil,
                $detailRKA,
                $rkaUid,
                $namaFile,
                $driveUrl
            ) {
                $rka = RKA::create([
                    'saplarin_perencanaan_rka_uid' => $rkaUid,

                    'saplarin_perencanaan_rka_unit_kerja' =>
                    $request->unit_kerja,

                    'saplarin_perencanaan_rka_sub_kegiatan_id' =>
                    $request->sub_kegiatan_id,

                    'saplarin_perencanaan_rka_tahun_anggaran' =>
                    $request->tahun_anggaran,

                    'saplarin_perencanaan_rka_versi' =>
                    $request->versi,

                    'saplarin_perencanaan_rka_urutan_versi' =>
                    $request->urutan_versi,

                    'saplarin_perencanaan_rka_nama_file' =>
                    $namaFile,

                    'saplarin_perencanaan_rka_file_path' =>
                    $driveUrl,

                    'saplarin_perencanaan_rka_metadata' =>
                    $hasil['metadata'] ?? [],

                    'saplarin_perencanaan_rka_total_anggaran' =>
                    (float) $hasil['total_anggaran'],

                    'saplarin_perencanaan_rka_status' =>
                    'Menunggu Verifikasi',

                    'saplarin_perencanaan_rka_import_user_id' =>
                    session('perencanaan_user_id'),

                    'saplarin_perencanaan_rka_import_user_uid' =>
                    session('pegawai_id'),

                    'saplarin_perencanaan_rka_tanggal_import' =>
                    now(),
                ]);

                foreach ($detailRKA as $detail) {
                    $rka->detail()->create($detail);
                }
            });
        } catch (Throwable $e) {
            report($e);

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
        | SELESAI
        |--------------------------------------------------------------------------
        */

        $jenisFile = strtoupper($extension);

        $jumlahKomponen = count(array_filter(
            $hasil['detail'],
            fn($item) => ($item['jenis'] ?? '') === 'komponen'
        ));

        return redirect()
            ->route('perencanaan.rka.index')
            ->with(
                'success',
                "RKA berhasil diimpor menggunakan {$jenisFile}. {$jumlahKomponen} komponen berhasil dibaca dan file tersimpan di ArinDrive."
            );
    }

    /**
     * =========================================================
     * PARSING ULANG RKA
     * =========================================================
     */
    public function reparse(Request $request, string $uid)
    {
        $request->validate([
            'file_rka' => 'required|file|mimes:pdf,xlsx,xls|max:20480',
        ]);

        $rka = RKA::where(
            'saplarin_perencanaan_rka_uid',
            $uid
        )->firstOrFail();

        /*
        |--------------------------------------------------------------------------
        | CEK STATUS
        |--------------------------------------------------------------------------
        */

        if (in_array(
            $rka->saplarin_perencanaan_rka_status,
            ['Terverifikasi', 'Ditolak'],
            true
        )) {
            return back()->withErrors([
                'file_rka' => 'RKA yang sudah terverifikasi atau ditolak tidak dapat diparsing ulang.',
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | PARSING FILE
        |--------------------------------------------------------------------------
        */

        try {
            $file = $request->file('file_rka');

            $hasil = $this->parseFile($file);

            $this->validateParsedResult($hasil);

            $this->validateYear(
                $hasil,
                (int) $rka->saplarin_perencanaan_rka_tahun_anggaran
            );

            $subKegiatan = DB::table('saplarin_sub_kegiatan')
                ->where(
                    'sub_kegiatan_id',
                    $rka->saplarin_perencanaan_rka_sub_kegiatan_id
                )
                ->first();

            if (!$subKegiatan) {
                throw new RuntimeException(
                    'Master Sub Kegiatan tidak ditemukan.'
                );
            }

            $this->validateSubKegiatan(
                $hasil,
                $subKegiatan->sub_kegiatan_kode
            );
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'file_rka' => 'Parsing ulang gagal: ' . $e->getMessage(),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | NORMALISASI DETAIL BARU
        |--------------------------------------------------------------------------
        */

        $detailRKA = $this->normalizeDetails(
            $hasil['detail']
        );

        /*
        |--------------------------------------------------------------------------
        | UPDATE DETAIL DAN HEADER
        |--------------------------------------------------------------------------
        */

        try {
            DB::transaction(function () use (
                $rka,
                $hasil,
                $detailRKA
            ) {
                $lockedRKA = RKA::where(
                    'saplarin_perencanaan_rka_id',
                    $rka->saplarin_perencanaan_rka_id
                )
                    ->lockForUpdate()
                    ->firstOrFail();

                if (in_array(
                    $lockedRKA->saplarin_perencanaan_rka_status,
                    ['Terverifikasi', 'Ditolak'],
                    true
                )) {
                    throw new RuntimeException(
                        'Status RKA sudah final dan tidak dapat diparsing ulang.'
                    );
                }

                // Hapus detail lama.
                $lockedRKA->detail()->delete();

                // Simpan detail baru.
                foreach ($detailRKA as $detail) {
                    $lockedRKA->detail()->create($detail);
                }

                // Perbarui metadata.
                $lockedRKA->saplarin_perencanaan_rka_metadata =
                    $hasil['metadata'] ?? [];

                // Perbarui total anggaran.
                $lockedRKA->saplarin_perencanaan_rka_total_anggaran =
                    (float) $hasil['total_anggaran'];

                $lockedRKA->save();
            });
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'file_rka' => 'Gagal memperbarui hasil parsing: ' . $e->getMessage(),
            ]);
        }

        $extension = strtoupper(
            $request->file('file_rka')->getClientOriginalExtension()
        );

        return redirect()
            ->route('perencanaan.rka.show', $uid)
            ->with(
                'success',
                "Parsing ulang menggunakan {$extension} berhasil. Detail RKA telah diperbarui."
            );
    }

    /**
     * =========================================================
     * NORMALISASI DETAIL RKA
     * =========================================================
     */
    private function normalizeDetails(array $details): array
    {
        $result = [];

        foreach ($details as $index => $item) {
            $result[] = [
                'saplarin_perencanaan_rka_detail_kode_rekening' =>
                $item['kode_rekening'] ?? null,

                'saplarin_perencanaan_rka_detail_uraian' =>
                $item['uraian'] ?? '',

                'saplarin_perencanaan_rka_detail_jenis' =>
                $item['jenis'] ?? 'rekening',

                'saplarin_perencanaan_rka_detail_kegiatan' =>
                $item['kegiatan'] ?? null,

                'saplarin_perencanaan_rka_detail_koefisien' =>
                $this->numericValue($item['koefisien'] ?? 0),

                'saplarin_perencanaan_rka_detail_satuan' =>
                $item['satuan'] ?? null,

                'saplarin_perencanaan_rka_detail_volume' =>
                $this->numericValue($item['volume'] ?? 0),

                'saplarin_perencanaan_rka_detail_harga' =>
                $this->numericValue($item['harga'] ?? 0),

                'saplarin_perencanaan_rka_detail_ppn' =>
                $this->numericValue($item['ppn'] ?? 0),

                'saplarin_perencanaan_rka_detail_jumlah' =>
                $this->numericValue($item['jumlah'] ?? 0),

                'saplarin_perencanaan_rka_detail_spesifikasi' =>
                $item['spesifikasi'] ?? null,

                'saplarin_perencanaan_rka_detail_urutan' =>
                $item['urutan'] ?? ($index + 1),
            ];
        }

        return $result;
    }

    /**
     * KONVERSI ANGKA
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