<?php

namespace App\Services\ModulPerencanaan;

use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

class RKAExcelParserService
{
    /**
     * PARSE EXCEL RKA SIPD
     */
    public function parse(string $path): array
    {
        if (!is_file($path)) {
            throw new RuntimeException('File Excel tidak ditemukan.');
        }

        try {
            $spreadsheet = IOFactory::load($path);
        } catch (\Throwable $e) {
            throw new RuntimeException('File Excel gagal dibaca: ' . $e->getMessage());
        }

        $sheet = $this->findRkaSheet($spreadsheet);

        if (!$sheet) {
            throw new RuntimeException('Sheet rincian RKA tidak ditemukan.');
        }

        $metadata = $this->extractMetadata($sheet);
        $details = $this->extractDetails($sheet);
        $total = $this->extractTotal($sheet);

        if (empty($details)) {
            throw new RuntimeException('Komponen belanja tidak ditemukan dalam Excel.');
        }

        if ($total <= 0) {
            throw new RuntimeException('Total anggaran tidak ditemukan dalam Excel.');
        }

        return [
            'metadata' => $metadata,
            'detail' => $details,
            'total_anggaran' => $total,
            'raw_text' => null,
            'source' => 'excel',
            'jumlah_rekening' => count(array_filter($details, fn($item) => $item['jenis'] === 'rekening')),
            'jumlah_komponen' => count(array_filter($details, fn($item) => $item['jenis'] === 'komponen')),
        ];
    }

    /**
     * MENCARI SHEET RKA
     */
    private function findRkaSheet($spreadsheet)
    {
        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            $maxRow = $sheet->getHighestDataRow();

            for ($row = 1; $row <= min($maxRow, 100); $row++) {
                $a = $this->cell($sheet, "A{$row}");
                $b = $this->cell($sheet, "B{$row}");

                if (stripos($a, 'Kode Rekening') !== false && stripos($b, 'Uraian') !== false) {
                    return $sheet;
                }
            }
        }

        return null;
    }

    /**
     * EKSTRAKSI METADATA
     */
    private function extractMetadata($sheet): array
    {
        $metadata = [
            'urusan' => null,
            'bidang_urusan' => null,
            'program' => null,
            'kegiatan' => null,
            'organisasi' => null,
            'unit_organisasi' => null,
            'sub_kegiatan' => null,
            'sumber_pendanaan' => null,
            'lokasi' => null,
            'waktu_pelaksanaan' => null,
            'kelompok_sasaran' => null,
            'tahun_anggaran' => null,
            'kode_sub_kegiatan' => null,
            'nama_sub_kegiatan' => null,
            'alokasi' => [],
        ];

        $labels = [
            'Urusan Pemerintahan' => 'urusan',
            'Bidang Urusan' => 'bidang_urusan',
            'Program' => 'program',
            'Kegiatan' => 'kegiatan',
            'Organisasi' => 'organisasi',
            'Unit Organisasi' => 'unit_organisasi',
            'Sub Kegiatan' => 'sub_kegiatan',
            'Sumber Pendanaan' => 'sumber_pendanaan',
            'Lokasi' => 'lokasi',
            'Waktu Pelaksanaan' => 'waktu_pelaksanaan',
            'Kelompok Sasaran' => 'kelompok_sasaran',
        ];

        $maxRow = $sheet->getHighestDataRow();

        for ($row = 1; $row <= $maxRow; $row++) {
            $label = trim($this->cell($sheet, "A{$row}"));
            $value = trim($this->cell($sheet, "C{$row}"));

            foreach ($labels as $source => $target) {
                if (strcasecmp($label, $source) === 0) {
                    $metadata[$target] = $value !== '' ? $value : null;
                    break;
                }
            }

            // Tahun anggaran
            if (preg_match('/Tahun Anggaran\s+(\d{4})/i', $this->cell($sheet, "A{$row}"), $matches)) {
                $metadata['tahun_anggaran'] = (int) $matches[1];
            }

            // Alokasi
            if (preg_match('/^Alokasi\s+(\d{4})$/i', $label, $matches)) {
                $metadata['alokasi'][$matches[1]] = $this->toNumber($value);
            }
        }

        // Kode dan nama subkegiatan
        if (!empty($metadata['sub_kegiatan']) && preg_match('/^([\d.]+)\s+(.+)$/u', $metadata['sub_kegiatan'], $matches)) {
            $metadata['kode_sub_kegiatan'] = trim($matches[1]);
            $metadata['nama_sub_kegiatan'] = trim($matches[2]);
        }

        return $metadata;
    }

    /**
     * EKSTRAKSI DETAIL
     *
     * Kolom:
     * A = Kode rekening
     * B = Uraian
     * C = Koefisien
     * D = Satuan
     * E = Harga
     * F = PPN
     * G = Jumlah
     */
    private function extractDetails($sheet): array
    {
        $items = [];
        $maxRow = $sheet->getHighestDataRow();

        $urutan = 0;
        $rekeningAktif = null;
        $kegiatanAktif = null;

        $mulaiDetail = false;

        for ($row = 1; $row <= $maxRow; $row++) {
            $kode = trim($this->cell($sheet, "A{$row}"));
            $uraianRaw = $this->cell($sheet, "B{$row}");

            $uraian = trim($uraianRaw);

            $koefisien = $this->rawValue($sheet, "C{$row}");
            $satuan = trim($this->cell($sheet, "D{$row}"));
            $harga = $this->rawValue($sheet, "E{$row}");
            $ppn = $this->rawValue($sheet, "F{$row}");
            $jumlah = $this->rawValue($sheet, "G{$row}");

            // Mulai bagian rincian belanja.
            if (stripos($kode, 'Kode Rekening') !== false || stripos($uraian, 'Kode Rekening') !== false) {
                $mulaiDetail = true;
                continue;
            }

            if (!$mulaiDetail) {
                continue;
            }

            if ($uraian === '' && $kode === '') {
                continue;
            }

            // Total akhir.
            if (strcasecmp($kode, 'Jumlah') === 0) {
                continue;
            }

            // Rekening.
            if ($kode !== '' && $this->isAccountCode($kode)) {
                $urutan++;

                $items[] = [
                    'kode_rekening' => $kode,
                    'uraian' => $uraian,
                    'jenis' => 'rekening',
                    'koefisien' => 0,
                    'satuan' => null,
                    'volume' => 0,
                    'harga' => 0,
                    'ppn' => 0,
                    'jumlah' => $this->toNumber($jumlah),
                    'spesifikasi' => null,
                    'kegiatan' => null,
                    'rekening_induk' => null,
                    'urutan' => $urutan,
                ];

                // Rekening terbaru menjadi induk komponen.
                $rekeningAktif = $kode;

                continue;
            }

            // Penanda kegiatan SIPD.
            if (preg_match('/^\[\s*#\s*\]\s*(.+)/u', $uraian, $matches)) {
                $kegiatanAktif = trim($matches[1]);

                // Buang informasi sumber dana jika berada
                // dalam satu sel yang sama.
                $kegiatanAktif = preg_replace('/\s*Sumber Dana\s*:.*$/isu', '', $kegiatanAktif);

                $kegiatanAktif = trim($kegiatanAktif);

                continue;
            }

            // Kelompok belanja [ - ].
            // Tidak disimpan sebagai komponen.
            if (preg_match('/^\[\s*-\s*\]/u', $uraian)) {
                continue;
            }

            // Baris sumber dana.
            if (stripos($uraian, 'Sumber Dana :') === 0) {
                continue;
            }

            // Baris komponen harus memiliki nilai jumlah.
            if ($uraian === '' || $jumlah === null || $jumlah === '') {
                continue;
            }

            // Pecah uraian dan spesifikasi.
            $parsed = $this->parseDescription($uraianRaw);

            if ($parsed['uraian'] === '') {
                continue;
            }

            $volume = $this->extractVolume($koefisien);

            $hargaValue = $this->toNumber($harga);
            $jumlahValue = $this->toNumber($jumlah);

            if ($jumlahValue <= 0) {
                continue;
            }

            $urutan++;

            $items[] = [
                'kode_rekening' => null,
                'uraian' => $parsed['uraian'],
                'jenis' => 'komponen',
                'koefisien' => $volume,
                'satuan' => $satuan !== '' ? $satuan : null,
                'volume' => $volume,
                'harga' => $hargaValue,
                'ppn' => $this->parsePpn($ppn),
                'jumlah' => $jumlahValue,
                'spesifikasi' => $parsed['spesifikasi'],
                'kegiatan' => $kegiatanAktif,
                'rekening_induk' => $rekeningAktif,
                'urutan' => $urutan,
            ];
        }

        return $items;
    }

    /**
     * PARSE URAIAN DAN SPESIFIKASI
     */
    private function parseDescription(string $value): array
    {
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        $lines = array_values(array_filter(array_map('trim', explode("\n", $value)), fn($line) => $line !== ''));

        $uraian = [];
        $spesifikasi = [];

        $insideSpec = false;

        foreach ($lines as $line) {
            if (preg_match('/^Spesifikasi\s*:/iu', $line)) {
                $insideSpec = true;

                $line = preg_replace('/^Spesifikasi\s*:\s*/iu', '', $line);

                if ($line !== '') {
                    $spesifikasi[] = $line;
                }

                continue;
            }

            if ($insideSpec) {
                $spesifikasi[] = $line;
            } else {
                $uraian[] = $line;
            }
        }

        return [
            'uraian' => trim(implode(' ', $uraian)),
            'spesifikasi' => !empty($spesifikasi) ? trim(implode(' ', $spesifikasi)) : null,
        ];
    }

    /**
     * DETEKSI KODE REKENING
     */
    private function isAccountCode(string $kode): bool
    {
        return (bool) preg_match('/^\d+(?:\.\d+)+$/', $kode) || (bool) preg_match('/^\d{1,2}$/', $kode);
    }

    /**
     * EKSTRAK VOLUME DARI KOEFISIEN
     *
     * Contoh:
     * 98 Pcs       => 98
     * 84 Orang/Kali => 84
     * 1.200 Buah   => 1200
     */
    private function extractVolume($value): float
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $value = trim((string) $value);

        if (preg_match('/^([\d.,]+)\s*/u', $value, $matches)) {
            return $this->toNumber($matches[1]);
        }

        return 0;
    }

    /**
     * PARSE PPN
     *
     * 0%  => 0
     * 11% => 11
     */
    private function parsePpn($value): float
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $value = str_replace('%', '', trim((string) $value));

        return $this->toNumber($value);
    }

    /**
     * TOTAL ANGGARAN
     */
    private function extractTotal($sheet): float
    {
        $maxRow = $sheet->getHighestDataRow();

        for ($row = $maxRow; $row >= 1; $row--) {
            $kode = trim($this->cell($sheet, "A{$row}"));

            if (strcasecmp($kode, 'Jumlah') === 0) {
                return $this->toNumber($this->rawValue($sheet, "G{$row}"));
            }
        }

        return 0;
    }

    /**
     * MEMBACA NILAI SEL SEBAGAI STRING
     */
    private function cell($sheet, string $coordinate): string
    {
        $value = $sheet->getCell($coordinate)->getCalculatedValue();

        if ($value === null) {
            return '';
        }

        return trim((string) $value);
    }

    /**
     * MEMBACA NILAI ASLI SEL
     */
    private function rawValue($sheet, string $coordinate)
    {
        return $sheet->getCell($coordinate)->getCalculatedValue();
    }

    /**
     * KONVERSI ANGKA INDONESIA
     */
    private function toNumber($value): float
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $value = trim((string) $value);
        $value = str_replace(' ', '', $value);

        if (strpos($value, ',') !== false) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        }

        return is_numeric($value) ? (float) $value : 0;
    }
}