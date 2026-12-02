<?php

namespace App\Services\ModulPerencanaan;

use RuntimeException;
use Smalot\PdfParser\Parser;

class RKAParserService
{
    /**
     * PARSE PDF RKA
     */
    public function parse(string $path): array
    {
        if (!is_file($path)) {
            throw new RuntimeException('File PDF tidak ditemukan.');
        }

        $parser = new Parser();
        $pdf = $parser->parseFile($path);
        $text = $pdf->getText();

        if (trim($text) === '') {
            throw new RuntimeException('PDF tidak memiliki teks yang bisa dibaca.');
        }

        $metadata = $this->extractMetadata($text);
        $details = $this->extractDetails($text);
        $total = $this->extractTotal($text);

        if (empty($details)) {
            throw new RuntimeException('Rincian belanja tidak berhasil dibaca dari PDF.');
        }

        if ($total <= 0) {
            throw new RuntimeException('Total anggaran tidak berhasil dibaca dari PDF.');
        }

        return [
            'metadata' => $metadata,
            'detail' => $details,
            'total_anggaran' => $total,
            'raw_text' => $text,
        ];
    }

    /**
     * METADATA DOKUMEN
     */
    private function extractMetadata(string $text): array
    {
        $labels = [
            'urusan' => 'Urusan Pemerintahan',
            'bidang_urusan' => 'Bidang Urusan',
            'program' => 'Program',
            'kegiatan' => 'Kegiatan',
            'organisasi' => 'Organisasi',
            'unit_organisasi' => 'Unit Organisasi',
            'sub_kegiatan' => 'Sub Kegiatan',
            'sumber_pendanaan' => 'Sumber Pendanaan',
            'lokasi' => 'Lokasi',
            'waktu_pelaksanaan' => 'Waktu Pelaksanaan',
            'kelompok_sasaran' => 'Kelompok Sasaran',
        ];

        $result = [];

        foreach ($labels as $key => $label) {
            $pattern = '/^\s*' . preg_quote($label, '/') . '\s*:\s*(.*?)\s*$/mi';

            $result[$key] = preg_match($pattern, $text, $matches) ? trim($matches[1]) : null;
        }

        $result['tahun_anggaran'] = null;

        if (preg_match('/Tahun Anggaran\s+(\d{4})/i', $text, $matches)) {
            $result['tahun_anggaran'] = (int) $matches[1];
        }

        $result['kode_sub_kegiatan'] = null;
        $result['nama_sub_kegiatan'] = null;

        if (!empty($result['sub_kegiatan']) && preg_match('/^([\d.]+)\s+(.+)$/', $result['sub_kegiatan'], $matches)) {
            $result['kode_sub_kegiatan'] = trim($matches[1]);
            $result['nama_sub_kegiatan'] = trim($matches[2]);
        }

        $result['alokasi'] = [];

        preg_match_all('/Alokasi\s+(\d{4})\s*:\s*Rp\s*([\d.,]+)/i', $text, $alokasi, PREG_SET_ORDER);

        foreach ($alokasi as $item) {
            $result['alokasi'][$item[1]] = $this->toNumber($item[2]);
        }

        return $result;
    }

    /**
     * EKSTRAKSI DETAIL RKA
     */
    private function extractDetails(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text);

        $items = [];
        $insideDetail = false;
        $urutan = 0;

        $rekeningAktif = null;
        $kegiatanAktif = null;

        $pendingName = null;
        $pendingSpec = null;
        $pendingCalculation = null;

        foreach ($lines as $line) {
            $line = trim(preg_replace('/\s+/u', ' ', $line));

            if ($line === '') {
                continue;
            }

            if (stripos($line, 'Rincian Anggaran Belanja Kegiatan') !== false) {
                $insideDetail = true;
                continue;
            }

            if (!$insideDetail) {
                continue;
            }

            // Header dan footer halaman.
            if (preg_match('/^SIPD-RI:/i', $line) || preg_match('/^Halaman\s+\d+/i', $line) || stripos($line, 'Kode Rekening') !== false || stripos($line, 'Rincian Perhitungan') !== false || stripos($line, 'Koefisien') !== false || preg_match('/^[1-7](?:\s+[1-7])+$/', $line)) {
                continue;
            }

            // Penanda kegiatan.
            if (preg_match('/^\[\s*#\s*\]\s*Kegiatan\s+(.+)$/iu', $line, $matches)) {
                $kegiatanAktif = trim($matches[1]);

                $pendingName = null;
                $pendingSpec = null;
                $pendingCalculation = null;

                continue;
            }

            // Sumber dana.
            if (stripos($line, 'Sumber Dana :') === 0) {
                continue;
            }

            // Kelompok ASB.
            if (preg_match('/^\[\s*-\s*\]/u', $line)) {
                continue;
            }

            // Jumlah akhir.
            if (preg_match('/^Jumlah\s+(?:Rp\s*)?[\d.,]+$/i', $line)) {
                continue;
            }

            // Spesifikasi.
            if (stripos($line, 'Spesifikasi :') === 0) {
                $spec = trim(preg_replace('/^Spesifikasi\s*:\s*/i', '', $line));

                if ($pendingName !== null) {
                    $pendingSpec = trim(($pendingSpec ?? '') . ' ' . $spec);
                } elseif (!empty($items)) {
                    $lastIndex = count($items) - 1;

                    if ($items[$lastIndex]['jenis'] === 'komponen') {
                        $items[$lastIndex]['spesifikasi'] = trim(($items[$lastIndex]['spesifikasi'] ?? '') . ' ' . $spec);
                    }
                }

                continue;
            }

            // Lanjutan spesifikasi yang terpotong.
            if ($pendingName !== null && $pendingSpec !== null && !$this->isPartialCalculationLine($line) && !$this->isPossibleComponentName($line) && !preg_match('/^Spesifikasi\s*:/i', $line)) {
                $pendingSpec = trim($pendingSpec . ' ' . $line);
                continue;
            }

            // Rekening belanja.
            $rekening = $this->parseRekeningLine($line, $urutan + 1);

            if ($rekening !== null) {
                $urutan++;

                $rekening['kegiatan'] = null;

                $items[] = $rekening;

                $rekeningAktif = $rekening['kode_rekening'];

                $pendingName = null;
                $pendingSpec = null;
                $pendingCalculation = null;

                continue;
            }

            // Komponen dengan nama dan perhitungan satu baris.
            $component = $this->parseComponentRow($line, $urutan + 1);

            if ($component !== null) {
                $urutan++;

                $component['kegiatan'] = $kegiatanAktif;
                $component['rekening_induk'] = $rekeningAktif;

                $items[] = $component;

                $pendingName = null;
                $pendingSpec = null;
                $pendingCalculation = null;

                continue;
            }

            // Baris perhitungan komponen.
            if ($pendingName !== null) {
                $calculationText = trim(($pendingCalculation ?? '') . ' ' . $line);

                $calculation = $this->parseComponentCalculationLine($calculationText, $pendingName, $pendingSpec, $urutan + 1);

                if ($calculation !== null) {
                    $urutan++;

                    $calculation['kegiatan'] = $kegiatanAktif;
                    $calculation['rekening_induk'] = $rekeningAktif;

                    $items[] = $calculation;

                    $pendingName = null;
                    $pendingSpec = null;
                    $pendingCalculation = null;

                    continue;
                }

                // Simpan baris yang kemungkinan merupakan
                // bagian dari perhitungan yang terpotong.
                if ($this->isPartialCalculationLine($line)) {
                    $pendingCalculation = $calculationText;
                    continue;
                }
            }

            // Nama komponen.
            if ($this->isPossibleComponentName($line)) {
                $pendingName = $line;
                $pendingSpec = null;
                $pendingCalculation = null;
            }
        }

        return $items;
    }

    /**
     * PARSE REKENING
     */
    private function parseRekeningLine(string $line, int $urutan): ?array
    {
        $number = '(?:\d{1,3}(?:\.\d{3})+|\d+)(?:,\d{1,2})?';

        $pattern = '/^((?:\d+\.)+\d+|\d{1,2})\s+(.+?)\s+(' . $number . ')$/u';

        if (!preg_match($pattern, trim($line), $matches)) {
            return null;
        }

        $kode = trim($matches[1]);
        $uraian = trim($matches[2]);
        $jumlah = $this->toNumber($matches[3]);

        if ($kode === '' || $uraian === '') {
            return null;
        }

        return [
            'kode_rekening' => $kode,
            'uraian' => $uraian,
            'jenis' => 'rekening',
            'koefisien' => 0,
            'satuan' => null,
            'volume' => 0,
            'harga' => 0,
            'ppn' => 0,
            'jumlah' => $jumlah,
            'spesifikasi' => null,
            'kegiatan' => null,
            'rekening_induk' => null,
            'urutan' => $urutan,
        ];
    }

    /**
     * PARSE KOMPONEN SATU BARIS
     */
    private function parseComponentRow(string $line, int $urutan): ?array
    {
        $number = '(?:\d{1,3}(?:\.\d{3})+|\d+)(?:,\d{1,2})?';

        $pattern = '/^(.+?)\s+(' . $number . ')\s+(.+?)\s+(' . $number . ')(\d{1,2})%\s+(' . $number . ')$/u';

        if (!preg_match($pattern, trim($line), $matches)) {
            return null;
        }

        return $this->buildComponent(trim($matches[1]), $matches[2], $matches[3], $matches[4], $matches[5], $matches[6], null, $urutan);
    }

    /**
     * PARSE KOMPONEN DUA BARIS
     *
     * Perbaikan utama:
     * $pattern sudah memiliki delimiter /.../u.
     * Jangan membungkusnya lagi dengan preg_match('/' . $pattern . '/u').
     */
    private function parseComponentCalculationLine(string $line, string $uraian, ?string $spesifikasi, int $urutan): ?array
    {
        $number = '(?:\d{1,3}(?:\.\d{3})+|\d+)(?:,\d{1,2})?';

        $pattern = '/^(' . $number . ')\s+(.+?)\s+(' . $number . ')(\d{1,2})%\s+(' . $number . ')$/u';

        // FIX: gunakan $pattern secara langsung.
        if (!preg_match($pattern, trim($line), $matches)) {
            return null;
        }

        return $this->buildComponent($uraian, $matches[1], $matches[2], $matches[3], $matches[4], $matches[5], $spesifikasi, $urutan);
    }

    /**
     * MEMBANGUN DATA KOMPONEN
     */
    private function buildComponent(string $uraian, string $koefisien, string $satuan, string $harga, string $ppn, string $jumlah, ?string $spesifikasi, int $urutan): ?array
    {
        $koefisienValue = $this->toNumber($koefisien);
        $hargaValue = $this->toNumber($harga);
        $ppnValue = $this->toNumber($ppn);
        $jumlahValue = $this->toNumber($jumlah);

        $satuanValue = $this->normalizeSatuan($satuan);

        if (trim($uraian) === '' || $koefisienValue <= 0 || $satuanValue === '' || $hargaValue <= 0 || $jumlahValue <= 0) {
            return null;
        }

        return [
            'kode_rekening' => null,
            'uraian' => trim($uraian),
            'jenis' => 'komponen',
            'koefisien' => $koefisienValue,
            'satuan' => $satuanValue,
            'volume' => $koefisienValue,
            'harga' => $hargaValue,
            'ppn' => $ppnValue,
            'jumlah' => $jumlahValue,
            'spesifikasi' => $spesifikasi,
            'kegiatan' => null,
            'rekening_induk' => null,
            'urutan' => $urutan,
        ];
    }

    /**
     * DETEKSI BARIS PERHITUNGAN YANG TERPOTONG
     */
    private function isPartialCalculationLine(string $line): bool
    {
        return (bool) preg_match('/^\d[\d.,]*\s+/', trim($line));
    }

    /**
     * DETEKSI NAMA KOMPONEN
     */
    private function isPossibleComponentName(string $line): bool
    {
        if ($line === '' || preg_match('/\d/', $line)) {
            return false;
        }

        $excluded = ['BELANJA DAERAH', 'Rincian Perhitungan', 'Kode Rekening', 'Uraian', 'Jumlah', 'Sumber Pendanaan', 'Provinsi Bali', 'Kepala Dinas', 'Pembahasan', 'Tanggal', 'Catatan', 'Dst', 'Tim Anggaran', 'Spesifikasi', 'SIPD-RI', 'Halaman'];

        foreach ($excluded as $word) {
            if (stripos($line, $word) === 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * NORMALISASI SATUAN
     *
     * LembarLembar => Lembar
     * Lembar Lembar => Lembar
     * Orang / Jam Orang / Jam => Orang / Jam
     */
    private function normalizeSatuan(string $satuan): string
    {
        $satuan = trim(preg_replace('/\s+/u', ' ', $satuan));

        if ($satuan === '') {
            return '';
        }

        // Menangani satuan yang menempel tanpa spasi,
        // misalnya LembarLembar.
        $length = mb_strlen($satuan);

        for ($i = 1; $i <= (int) floor($length / 2); $i++) {
            $first = mb_substr($satuan, 0, $i);
            $second = mb_substr($satuan, $i);

            if (mb_strtolower($first) === mb_strtolower($second)) {
                return trim($first);
            }
        }

        // Menangani satuan berulang dengan spasi.
        $parts = preg_split('/\s+/u', $satuan);
        $count = count($parts);

        if ($count >= 2 && $count % 2 === 0) {
            $half = (int) ($count / 2);

            $first = array_slice($parts, 0, $half);
            $second = array_slice($parts, $half);

            if (mb_strtolower(implode(' ', $first)) === mb_strtolower(implode(' ', $second))) {
                return implode(' ', $first);
            }
        }

        return $satuan;
    }

    /**
     * TOTAL ANGGARAN PDF
     */
    private function extractTotal(string $text): float
    {
        $pattern = '/^\s*Jumlah\s+(?:Rp\s*)?([\d.]+,\d{2})\s*$/mi';

        preg_match_all($pattern, $text, $matches);

        if (!empty($matches[1])) {
            return $this->toNumber(end($matches[1]));
        }

        return 0;
    }

    /**
     * FORMAT ANGKA INDONESIA
     */
    private function toNumber(?string $value): float
    {
        if ($value === null || trim($value) === '') {
            return 0;
        }

        $value = trim($value);
        $value = str_replace(' ', '', $value);

        if (strpos($value, ',') !== false) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        }

        return is_numeric($value) ? (float) $value : 0;
    }
}