<?php namespace App\Services\ModulPerencanaan;

use RuntimeException;
use Smalot\PdfParser\Parser;

class RKAParserService
{
    public function parse(string $path): array
    {
        if (!is_file($path)) {
            throw new RuntimeException('File PDF tidak ditemukan.');
        }

        $parser = new Parser();
        $pdf = $parser->parseFile($path);
        $text = $pdf->getText();

        if (trim($text) === '') {
            throw new RuntimeException('PDF tidak memiliki teks yang bisa dibaca. PDF hasil scan belum didukung.');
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
     * EKSTRAKSI RINCIAN BELANJA
     */

    private function extractDetails(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', $text);

        $items = [];
        $insideDetail = false;
        $urutan = 0;

        // Penampung nama dan spesifikasi komponen.
        $pendingName = null;
        $pendingSpec = null;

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

            // Abaikan header tabel.
            if (preg_match('/^SIPD-RI:/i', $line) || preg_match('/^Halaman\s+\d+/i', $line) || stripos($line, 'Kode Rekening') !== false || stripos($line, 'Koefisien') !== false || stripos($line, 'Rincian Perhitungan') !== false || preg_match('/^(?:[1-7]\s+){6}[1-7]$/', $line)) {
                continue;
            }

            // Abaikan kelompok ASB dan sumber dana.
            if (preg_match('/^\[\s*[#-]\s*\]/u', $line) || stripos($line, 'Sumber Dana :') === 0) {
                continue;
            }

            // Abaikan total akhir.
            if (preg_match('/^Jumlah\s+(?:Rp\s*)?[\d.,]+$/i', $line)) {
                $pendingName = null;
                $pendingSpec = null;
                continue;
            }

            // Simpan spesifikasi sementara.
            if (stripos($line, 'Spesifikasi :') === 0) {
                $pendingSpec = trim(preg_replace('/^Spesifikasi\s*:\s*/i', '', $line));

                continue;
            }

            /*
             * Jika baris merupakan perhitungan komponen,
             * pasangkan dengan nama yang sudah ditampung.
             */
            if ($pendingName !== null && $this->isComponentCalculationLine($line)) {
                $component = $this->parseComponentCalculationLine($line, $pendingName, $pendingSpec, $urutan + 1);

                if ($component !== null) {
                    $urutan++;
                    $items[] = $component;

                    $pendingName = null;
                    $pendingSpec = null;

                    continue;
                }
            }

            // Baca rekening.
            $rekening = $this->parseRekeningLine($line, $urutan + 1);

            if ($rekening !== null) {
                $urutan++;
                $items[] = $rekening;

                // Reset agar nama komponen tidak menempel ke rekening berikutnya.
                $pendingName = null;
                $pendingSpec = null;

                continue;
            }

            /*
             * Baris teks tanpa angka yang bukan rekening
             * dianggap sebagai kandidat nama komponen.
             */
            if ($this->isPossibleComponentName($line)) {
                $pendingName = $line;
                $pendingSpec = null;
            }
        }

        return $items;
    }

    /**
     * Mengecek kemungkinan sebuah baris merupakan nama komponen.
     */
    private function isPossibleComponentName(string $line): bool
    {
        if ($line === '') {
            return false;
        }

        // Nama komponen tidak boleh berupa baris yang mengandung angka.
        if (preg_match('/\d/', $line)) {
            return false;
        }

        $excluded = ['BELANJA DAERAH', 'Rincian Perhitungan', 'Kode Rekening', 'Uraian', 'Jumlah', 'Sumber Pendanaan', 'Provinsi Bali', 'Kepala Dinas', 'Pembahasan', 'Tanggal', 'Catatan', 'Dst'];

        foreach ($excluded as $word) {
            if (stripos($line, $word) === 0) {
                return false;
            }
        }

        return true;
    }

    /**
     * Mengecek apakah baris berisi volume, satuan, harga, PPN, jumlah.
     */

    private function isComponentCalculationLine(string $line): bool
    {
        $number = '(?:\d{1,3}(?:\.\d{3})+|\d+)(?:,\d{1,2})?';
        $percent = '\d+(?:[.,]\d+)?%';

        return (bool) preg_match('/^' . $number . '\s+.+\s+' . $number . '\s+' . $percent . '\s+' . $number . '$/u', trim($line));
    }

    /**
     * PARSE KOMPONEN BELANJA
     *
     * Format:
     * Fotocopy 21315 Lembar Lembar 400,00 0% 8.526.000,00
     * Snack 200 Orang / Kali Orang / Kali 15.000,00 0% 3.000.000,00
     * Makan 200 Kotak Kotak 30.000,00 0% 6.000.000,00
     */
    private function parseComponentLine(string $line, int $urutan): ?array
    {
        $number = '(?:\d{1,3}(?:\.\d{3})+|\d+)(?:,\d{1,2})?';
        $percent = '\d+(?:[.,]\d+)?%';

        $pattern = '/^(.+?)\s+(' . $number . ')\s+(.+?)\s+(' . $number . ')\s+(' . $percent . ')\s+(' . $number . ')$/u';

        if (!preg_match($pattern, trim($line), $m)) {
            return null;
        }

        $uraian = trim($m[1]);
        $koefisien = $this->toNumber($m[2]);
        $satuanRaw = trim($m[3]);
        $harga = $this->toNumber($m[4]);
        $ppn = $this->toNumber(str_replace('%', '', $m[5]));
        $jumlah = $this->toNumber($m[6]);

        $satuan = $this->normalizeSatuan($satuanRaw);

        if ($uraian === '' || $satuan === '' || $koefisien <= 0 || $harga <= 0 || $jumlah <= 0) {
            return null;
        }

        return [
            'kode_rekening' => null,
            'uraian' => $uraian,
            'jenis' => 'komponen',
            'koefisien' => $koefisien,
            'satuan' => $satuan,
            'volume' => $koefisien,
            'harga' => $harga,
            'ppn' => $ppn,
            'jumlah' => $jumlah,
            'spesifikasi' => null,
            'urutan' => $urutan,
        ];
    }

    /**
     * Normalisasi satuan yang tercetak dua kali.
     *
     * Lembar Lembar       => Lembar
     * Orang / Kali Orang / Kali => Orang / Kali
     */
    private function normalizeSatuan(string $satuan): string
    {
        $satuan = trim(preg_replace('/\s+/u', ' ', $satuan));

        $length = strlen($satuan);

        if ($length > 0 && $length % 2 === 0) {
            $half = (int) ($length / 2);

            $first = trim(substr($satuan, 0, $half));
            $second = trim(substr($satuan, $half));

            if ($first !== '' && strcasecmp($first, $second) === 0) {
                return $first;
            }
        }

        // Cadangan untuk teks satuan yang dipisahkan spasi.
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
     * PARSE REKENING / KELOMPOK BELANJA
     *
     * Kode rekening harus:
     * - Satu digit untuk rekening induk (contoh: 5)
     * - Memiliki titik untuk rekening bertingkat (contoh: 5.1.02)
     *
     * Angka volume seperti 21315 dan 200 tidak boleh dianggap
     * sebagai kode rekening.
     */
    private function parseRekeningLine(string $line, int $urutan): ?array
    {
        $number = '(?:\d{1,3}(?:\.\d{3})+|\d+)(?:,\d{1,2})?';

        $pattern = '/^((?:\d+\.)+\d+|\d{1,2})\s+(.+?)\s+(' . $number . ')$/u';

        if (!preg_match($pattern, trim($line), $m)) {
            return null;
        }

        $kode = trim($m[1]);
        $uraian = trim($m[2]);
        $jumlah = $this->toNumber($m[3]);

        if ($kode === '' || $uraian === '') {
            return null;
        }

        return $this->baseItem($kode, $uraian, 'rekening', $jumlah, $urutan);
    }

    /**
     * FORMAT DATA REKENING
     */
    private function baseItem(?string $kode, string $uraian, string $jenis, float $jumlah, int $urutan): array
    {
        return [
            'kode_rekening' => $kode,
            'uraian' => $uraian,
            'jenis' => $jenis,
            'koefisien' => 0,
            'satuan' => null,
            'volume' => 0,
            'harga' => 0,
            'ppn' => 0,
            'jumlah' => $jumlah,
            'spesifikasi' => null,
            'urutan' => $urutan,
        ];
    }

    /**
     * TOTAL ANGGARAN PDF
     *
     * Ambil Jumlah akhir pada dokumen.
     * Tidak menjumlahkan seluruh rekening dan komponen.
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

    private function parseComponentCalculationLine(string $line, string $uraian, ?string $spesifikasi, int $urutan): ?array
    {
        $number = '(?:\d{1,3}(?:\.\d{3})+|\d+)(?:,\d{1,2})?';
        $percent = '\d+(?:[.,]\d+)?%';

        /*
         * Contoh:
         * 21315 Lembar Lembar 400,00 0% 8.526.000,00
         * 200 Orang / Kali Orang / Kali 15.000,00 0% 3.000.000,00
         * 200 Kotak Kotak 30.000,00 0% 6.000.000,00
         */

        $pattern = '/^(' . $number . ')\s+(.+?)\s+(' . $number . ')\s+(' . $percent . ')\s+(' . $number . ')$/u';

        if (!preg_match($pattern, trim($line), $m)) {
            return null;
        }

        $koefisien = $this->toNumber($m[1]);
        $satuan = $this->normalizeSatuan(trim($m[2]));
        $harga = $this->toNumber($m[3]);
        $ppn = $this->toNumber(str_replace('%', '', $m[4]));
        $jumlah = $this->toNumber($m[5]);

        if ($uraian === '' || $koefisien <= 0 || $satuan === '' || $harga <= 0 || $jumlah <= 0) {
            return null;
        }

        return [
            'kode_rekening' => null,
            'uraian' => trim($uraian),
            'jenis' => 'komponen',
            'koefisien' => $koefisien,
            'satuan' => $satuan,
            'volume' => $koefisien,
            'harga' => $harga,
            'ppn' => $ppn,
            'jumlah' => $jumlah,
            'spesifikasi' => $spesifikasi,
            'urutan' => $urutan,
        ];
    }
}