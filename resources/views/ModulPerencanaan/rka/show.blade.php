@extends('ModulPerencanaan.layouts.app')

@section('content')

    <style>
        .rka-page {
            color: #24344d;
        }

        .rka-card {
            border: 1px solid #e7edf5;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(15, 42, 77, .04);
            overflow: hidden;
            background: #fff;
        }

        .rka-card-header {
            background: #fff;
            border-bottom: 1px solid #e9eef5;
            padding: 18px 22px;
        }

        .rka-summary {
            border: 1px solid #e7edf5;
            border-radius: 12px;
            background: #fff;
            padding: 20px;
            height: 100%;
        }

        .rka-summary-label {
            color: #7b8ba3;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .5px;
        }

        .rka-summary-value {
            color: #12345b;
            font-size: 22px;
            font-weight: 750;
            margin-top: 8px;
        }

        /* TABEL */
        .rka-table {
            min-width: 1250px;
            margin-bottom: 0;
        }

        .rka-table thead th {
            background: #f5f8fc;
            color: #60718a;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .4px;
            padding: 13px 12px;
            border-bottom: 1px solid #e2e9f2;
            white-space: nowrap;
        }

        .rka-table tbody td {
            padding: 13px 12px;
            border-bottom: 1px solid #edf1f6;
            vertical-align: middle;
            font-size: 13px;
        }

        /* REKENING / KELOMPOK ANGGARAN */
        .rka-row-rekening td {
            background: #edf4fc !important;
            color: #254466;
            font-weight: 650;
            border-bottom: 1px solid #dce7f3 !important;
        }

        .rka-row-rekening .rka-uraian,
        .rka-row-rekening .rka-kode {
            font-weight: 750;
        }

        .rka-row-rekening .rka-kode {
            color: #174b80;
        }

        /* KOMPONEN BELANJA */
        .rka-row-komponen td {
            background: #fff !important;
            border-bottom: 1px solid #edf2f6 !important;
            color: #475569;
        }

        .rka-row-komponen:hover td {
            background: #f5fbf7 !important;
        }

        /* INDENTASI KOMPONEN */
        .rka-komponen-indent {
            position: relative;
            padding-left: 38px !important;
        }

        .rka-komponen-indent::before {
            content: '';
            position: absolute;
            left: 19px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dce9e2;
        }

        .rka-komponen-indent::after {
            content: '';
            position: absolute;
            left: 19px;
            top: 50%;
            width: 12px;
            height: 2px;
            background: #a7cdb5;
        }

        /* INDENTASI URAIAN KOMPONEN */
        .rka-komponen-content {
            position: relative;
            padding-left: 35px !important;
        }

        .rka-komponen-content::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dce9e2;
        }

        .rka-komponen-content::after {
            content: '';
            position: absolute;
            left: 15px;
            top: 50%;
            width: 12px;
            height: 2px;
            background: #a7cdb5;
        }

        .rka-komponen-title {
            font-weight: 650;
            color: #334b3c;
        }

        .rka-satuan {
            color: #64748b;
            font-size: 12px;
            white-space: nowrap;
        }

        /* BADGE JENIS */
        .rka-type {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 9px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .3px;
            white-space: nowrap;
        }

        .rka-type-rekening {
            background: #dceafa;
            color: #285b91;
        }

        .rka-type-komponen {
            background: #e3f5e9;
            color: #23804b;
        }

        /* NOMINAL */
        .rka-amount {
            font-weight: 750;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
            color: #253c59;
        }

        .rka-row-komponen .rka-amount {
            color: #23804b;
        }

        /* TOTAL */
        .rka-total-footer td {
            background: #edf4ff !important;
            border-top: 2px solid #cbdcf5 !important;
            border-bottom: 0;
            padding: 19px 12px !important;
            color: #173f70;
            font-weight: 700;
        }

        .rka-total-value {
            color: #145bb5;
            font-size: 17px;
            font-weight: 800;
            white-space: nowrap;
        }

        /* METADATA */
        .rka-metadata-item {
            padding: 13px;
            border: 1px solid #edf1f6;
            border-radius: 9px;
            height: 100%;
            background: #fff;
        }

        .rka-metadata-label {
            color: #8290a5;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .rka-metadata-value {
            color: #34465f;
            font-size: 13px;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        /* LEGENDA */
        .rka-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
            font-size: 11px;
            color: #718096;
        }

        .rka-legend-item {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .rka-legend-dot {
            width: 9px;
            height: 9px;
            border-radius: 3px;
        }

        /* PANEL AKSI */
        .rka-action {
            border: 1px solid #e7edf5;
            border-radius: 10px;
            padding: 18px;
            height: 100%;
        }

        .rka-action h6 {
            font-weight: 700;
            font-size: 13px;
        }

        @media (max-width: 768px) {
            .rka-summary-value {
                font-size: 19px;
            }

            .rka-card-header {
                padding: 15px;
            }

            .rka-table {
                min-width: 1250px;
            }
        }
    </style>

    @php
        $status = $rka->saplarin_perencanaan_rka_status;

        $statusClass = match ($status) {
            'Terverifikasi' => 'bg-success',
            'Menunggu Verifikasi' => 'bg-warning text-dark',
            'Perlu Perbaikan' => 'bg-info text-dark',
            'Ditolak' => 'bg-danger',
            default => 'bg-secondary',
        };

        $isAdminFull = session('active_role') === 'Admin Full';

        $isFinal = in_array($status, ['Terverifikasi', 'Ditolak']);

        $metadata = $rka->saplarin_perencanaan_rka_metadata ?? [];
    @endphp

    <div class="container-fluid py-4 rka-page">

        {{-- HEADER --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h4 class="fw-bold mb-1">Detail RKA</h4>

                <div class="text-muted small">
                    {{ $rka->saplarin_perencanaan_rka_unit_kerja }}
                    <span class="mx-1">·</span>
                    Tahun Anggaran {{ $rka->saplarin_perencanaan_rka_tahun_anggaran }}
                    <span class="mx-1">·</span>
                    {{ $rka->saplarin_perencanaan_rka_versi }}
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if ($rka->saplarin_perencanaan_rka_file_path)
                    <a href="{{ $rka->saplarin_perencanaan_rka_file_path }}" target="_blank" rel="noopener noreferrer"
                        class="btn btn-primary btn-sm px-3">
                        <i class="bi bi-file-earmark-pdf me-1"></i>
                        Lihat PDF Asli
                    </a>
                @endif

                <a href="{{ route('perencanaan.rka.index') }}" class="btn btn-outline-secondary btn-sm px-3">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali
                </a>
            </div>
        </div>

        {{-- NOTIFIKASI --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle me-1"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Terjadi kesalahan:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- RINGKASAN --}}
        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="rka-summary">
                    <div class="rka-summary-label">
                        <i class="bi bi-wallet2 me-1"></i>
                        Total Anggaran
                    </div>

                    <div class="rka-summary-value">
                        Rp {{ number_format($rka->saplarin_perencanaan_rka_total_anggaran, 0, ',', '.') }}
                    </div>

                    <small class="text-muted">
                        Total pagu berdasarkan dokumen RKA
                    </small>
                </div>
            </div>

            <div class="col-md-4">
                <div class="rka-summary">
                    <div class="rka-summary-label">
                        <i class="bi bi-list-task me-1"></i>
                        Sub Kegiatan
                    </div>

                    <div class="fw-bold mt-2 text-dark">
                        {{ $subKegiatan->sub_kegiatan_nama ?? '-' }}
                    </div>

                    <small class="text-muted">
                        Kode: {{ $subKegiatan->sub_kegiatan_kode ?? '-' }}
                    </small>
                </div>
            </div>

            <div class="col-md-4">
                <div class="rka-summary">
                    <div class="rka-summary-label">
                        <i class="bi bi-shield-check me-1"></i>
                        Status Verifikasi
                    </div>

                    <div class="mt-2 mb-2">
                        <span class="badge {{ $statusClass }} px-3 py-2">
                            {{ $status ?: 'Belum Ada Status' }}
                        </span>
                    </div>

                    <small class="text-muted text-break">
                        {{ $rka->saplarin_perencanaan_rka_nama_file }}
                    </small>
                </div>
            </div>

        </div>

        {{-- PANEL VERIFIKASI ADMIN FULL --}}
        @if ($isAdminFull)

            <div class="rka-card mb-4">

                <div class="rka-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h6 class="fw-bold mb-1">
                            <i class="bi bi-shield-check text-primary me-2"></i>
                            Panel Verifikasi RKA
                        </h6>

                        <small class="text-muted">
                            Pemeriksaan dan persetujuan dokumen oleh Admin Full
                        </small>
                    </div>

                    @if ($status === 'Terverifikasi')
                        <span class="badge bg-success px-3 py-2">
                            <i class="bi bi-check-circle me-1"></i>
                            Sudah Diverifikasi
                        </span>
                    @elseif ($status === 'Ditolak')
                        <span class="badge bg-danger px-3 py-2">
                            <i class="bi bi-x-circle me-1"></i>
                            Ditolak
                        </span>
                    @else
                        <span class="badge bg-warning text-dark px-3 py-2">
                            Memerlukan Tindakan
                        </span>
                    @endif
                </div>

                <div class="card-body p-3 p-md-4">

                    @if ($isFinal)
                        <div class="alert {{ $status === 'Terverifikasi' ? 'alert-success' : 'alert-danger' }} mb-0">
                            @if ($status === 'Terverifikasi')
                                <i class="bi bi-check-circle me-2"></i>
                                Dokumen ini sudah diverifikasi. Tindakan verifikasi tidak tersedia lagi.
                            @else
                                <i class="bi bi-x-circle me-2"></i>
                                Dokumen ini sudah ditolak.
                            @endif
                        </div>
                    @else
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            Periksa kesesuaian rincian belanja dengan PDF asli sebelum melakukan verifikasi.
                        </div>

                        <div class="row g-3">

                            {{-- VERIFIKASI --}}
                            <div class="col-lg-4">
                                <div class="rka-action">
                                    <h6 class="text-success">
                                        <i class="bi bi-check-circle me-1"></i>
                                        Verifikasi RKA
                                    </h6>

                                    <p class="small text-muted">
                                        Menyetujui dokumen RKA setelah seluruh data dinyatakan sesuai.
                                    </p>

                                    <form method="POST"
                                        action="{{ route('perencanaan.rka.verifikasi', $rka->saplarin_perencanaan_rka_uid) }}"
                                        onsubmit="return confirm('Yakin ingin memverifikasi RKA ini?')">
                                        @csrf

                                        <button type="submit" class="btn btn-success btn-sm w-100">
                                            <i class="bi bi-check-circle me-1"></i>
                                            Verifikasi Sekarang
                                        </button>
                                    </form>
                                </div>
                            </div>

                            {{-- MINTA PERBAIKAN --}}
                            <div class="col-lg-4">
                                <div class="rka-action">
                                    <h6 class="text-warning">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>
                                        Minta Perbaikan
                                    </h6>

                                    <p class="small text-muted">
                                        Mengembalikan dokumen untuk diperbaiki.
                                    </p>

                                    <form method="POST"
                                        action="{{ route('perencanaan.rka.perbaikan', $rka->saplarin_perencanaan_rka_uid) }}"
                                        onsubmit="return confirm('Kirim RKA ini untuk diperbaiki?')">
                                        @csrf

                                        <div class="mb-3">
                                            <textarea name="catatan_verifikasi" class="form-control form-control-sm" rows="3"
                                                placeholder="Tuliskan catatan perbaikan..." required></textarea>
                                        </div>

                                        <button type="submit" class="btn btn-warning btn-sm w-100">
                                            <i class="bi bi-arrow-counterclockwise me-1"></i>
                                            Kirim Perbaikan
                                        </button>
                                    </form>
                                </div>
                            </div>

                            {{-- TOLAK --}}
                            <div class="col-lg-4">
                                <div class="rka-action">
                                    <h6 class="text-danger">
                                        <i class="bi bi-x-circle me-1"></i>
                                        Tolak RKA
                                    </h6>

                                    <p class="small text-muted">
                                        Menolak dokumen RKA yang tidak dapat diterima.
                                    </p>

                                    <form method="POST"
                                        action="{{ route('perencanaan.rka.tolak', $rka->saplarin_perencanaan_rka_uid) }}"
                                        onsubmit="return confirm('Yakin ingin menolak RKA ini?')">
                                        @csrf

                                        <div class="mb-3">
                                            <textarea name="catatan_verifikasi" class="form-control form-control-sm" rows="3"
                                                placeholder="Tuliskan alasan penolakan..." required></textarea>
                                        </div>

                                        <button type="submit" class="btn btn-danger btn-sm w-100">
                                            <i class="bi bi-x-circle me-1"></i>
                                            Tolak Dokumen
                                        </button>
                                    </form>
                                </div>
                            </div>

                        </div>
                    @endif

                    {{-- CATATAN VERIFIKASI SEBELUMNYA --}}
                    @if ($rka->saplarin_perencanaan_rka_catatan_verifikasi)
                        <div class="alert alert-secondary mt-3 mb-0">
                            <strong>
                                <i class="bi bi-chat-left-text me-1"></i>
                                Catatan Verifikasi:
                            </strong>

                            <div class="mt-1">
                                {{ $rka->saplarin_perencanaan_rka_catatan_verifikasi }}
                            </div>
                        </div>
                    @endif

                </div>
            </div>

        @endif

        {{-- CATATAN STATUS UNTUK OPERATOR --}}
        @if (!$isAdminFull && $rka->saplarin_perencanaan_rka_catatan_verifikasi)
            <div class="alert alert-info mb-4">
                <strong>
                    <i class="bi bi-chat-left-text me-1"></i>
                    Catatan Verifikator
                </strong>

                <div class="mt-1">
                    {{ $rka->saplarin_perencanaan_rka_catatan_verifikasi }}
                </div>
            </div>
        @endif

        {{-- METADATA --}}
        <div class="rka-card mb-4">

            <div class="rka-card-header">
                <div class="fw-bold">
                    <i class="bi bi-file-earmark-text text-primary me-2"></i>
                    Metadata Dokumen RKA
                </div>

                <small class="text-muted">
                    Informasi hasil ekstraksi identitas dokumen PDF
                </small>
            </div>

            <div class="card-body p-3 p-md-4">
                <div class="row g-3">

                    @forelse ($metadata as $key => $value)
                        @if (!is_array($value))
                            <div class="col-md-4 col-lg-3">
                                <div class="rka-metadata-item">
                                    <div class="rka-metadata-label">
                                        {{ ucwords(str_replace('_', ' ', $key)) }}
                                    </div>

                                    <div class="rka-metadata-value">
                                        {{ $value ?: '-' }}
                                    </div>
                                </div>
                            </div>
                        @endif
                    @empty
                        <div class="col-12 text-muted small">
                            Metadata belum tersedia.
                        </div>
                    @endforelse

                </div>
            </div>
        </div>

        {{-- RINCIAN BELANJA --}}
        <div class="rka-card">

            <div class="rka-card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h6 class="fw-bold mb-1">
                        <i class="bi bi-table text-primary me-2"></i>
                        Rincian Belanja RKA
                    </h6>

                    <small class="text-muted">
                        Struktur rekening dan komponen belanja hasil ekstraksi PDF asli
                    </small>
                </div>

                <span class="badge bg-primary px-3 py-2">
                    {{ $rka->detail->count() }} Baris
                </span>
            </div>

            {{-- LEGENDA --}}
            <div class="px-3 px-md-4 py-3 border-bottom bg-white">
                <div class="rka-legend">
                    <div class="rka-legend-item">
                        <span class="rka-legend-dot" style="background:#b8d2ef"></span>
                        <span>Rekening / Kelompok Belanja</span>
                    </div>

                    <div class="rka-legend-item">
                        <span class="rka-legend-dot" style="background:#9bd4ad"></span>
                        <span>Komponen / Isi Belanja</span>
                    </div>
                </div>
            </div>

            {{-- TABEL --}}
            <div class="table-responsive">
                <table class="table rka-table align-middle">

                    <thead>
                        <tr>
                            <th class="text-center" style="width:55px;">No</th>
                            <th style="min-width:180px;">Kode Rekening</th>
                            <th style="min-width:280px;">Uraian</th>
                            <th style="min-width:110px;">Jenis</th>
                            <th class="text-end" style="min-width:110px;">Koefisien</th>
                            <th style="min-width:120px;">Satuan</th>
                            <th class="text-end" style="min-width:130px;">Harga</th>
                            <th class="text-end" style="min-width:150px;">Jumlah</th>
                            <th style="min-width:180px;">Spesifikasi</th>
                        </tr>
                    </thead>

                    <tbody>

                        @forelse ($rka->detail as $i => $item)
                            @php
                                $kode = trim((string) ($item->saplarin_perencanaan_rka_detail_kode_rekening ?? ''));

                                $jenis = strtolower(
                                    trim((string) ($item->saplarin_perencanaan_rka_detail_jenis ?? '')),
                                );

                                $isKomponen = $jenis === 'komponen' || preg_match('/^\d{3,}$/', $kode);

                                $jumlah = $item->saplarin_perencanaan_rka_detail_jumlah ?? 0;
                                $harga = $item->saplarin_perencanaan_rka_detail_harga ?? 0;
                                $koefisien = $item->saplarin_perencanaan_rka_detail_koefisien ?? 0;
                                $satuan = $item->saplarin_perencanaan_rka_detail_satuan ?? null;
                            @endphp

                            <tr class="{{ $isKomponen ? 'rka-row-komponen' : 'rka-row-rekening' }}">

                                {{-- NO --}}
                                <td class="text-center text-muted">
                                    {{ $i + 1 }}
                                </td>

                                {{-- KODE REKENING --}}
                                <td class="{{ $isKomponen ? 'rka-komponen-indent' : '' }}">
                                    <span class="{{ $isKomponen ? 'text-muted' : 'rka-kode' }}">
                                        {{ $kode ?: '-' }}
                                    </span>
                                </td>

                                {{-- URAIAN --}}
                                <td class="{{ $isKomponen ? 'rka-komponen-content' : '' }}">
                                    <div class="{{ $isKomponen ? 'rka-komponen-title' : 'rka-uraian' }}">
                                        {{ $item->saplarin_perencanaan_rka_detail_uraian ?? '-' }}
                                    </div>
                                </td>

                                {{-- JENIS --}}
                                <td>
                                    @if ($isKomponen)
                                        <span class="rka-type rka-type-komponen">
                                            <i class="bi bi-box-seam"></i>
                                            KOMPONEN
                                        </span>
                                    @else
                                        <span class="rka-type rka-type-rekening">
                                            <i class="bi bi-folder2"></i>
                                            REKENING
                                        </span>
                                    @endif
                                </td>

                                {{-- KOEFISIEN --}}
                                <td class="text-end text-nowrap">
                                    @if ($isKomponen)
                                        {{ number_format((float) $koefisien, 0, ',', '.') }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>

                                {{-- SATUAN --}}
                                <td>
                                    @if ($isKomponen)
                                        <span class="rka-satuan">
                                            {{ $satuan ?: '-' }}
                                        </span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>

                                {{-- HARGA --}}
                                <td class="text-end text-nowrap">
                                    @if ($isKomponen && $harga > 0)
                                        {{ number_format($harga, 0, ',', '.') }}
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>

                                {{-- JUMLAH --}}
                                <td class="text-end">
                                    <span class="rka-amount">
                                        {{ number_format($jumlah, 0, ',', '.') }}
                                    </span>
                                </td>

                                {{-- SPESIFIKASI --}}
                                <td>
                                    <span class="text-muted">
                                        {{ $item->saplarin_perencanaan_rka_detail_spesifikasi ?: '-' }}
                                    </span>
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="9" class="text-center py-5">
                                    <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>

                                    <div class="fw-semibold text-muted">
                                        Belum ada rincian hasil ekstraksi.
                                    </div>
                                </td>
                            </tr>
                        @endforelse

                    </tbody>

                    {{-- TOTAL ANGGARAN --}}
                    @if ($rka->detail->isNotEmpty())
                        <tfoot>
                            <tr class="rka-total-footer">

                                <td colspan="7" class="text-end">
                                    TOTAL ANGGARAN
                                </td>

                                <td class="text-end">
                                    <span class="rka-total-value">
                                        Rp {{ number_format($rka->saplarin_perencanaan_rka_total_anggaran, 0, ',', '.') }}
                                    </span>
                                </td>

                                <td></td>

                            </tr>
                        </tfoot>
                    @endif

                </table>
            </div>

            {{-- KETERANGAN --}}
            <div class="px-3 px-md-4 py-3 bg-light border-top">
                <small class="text-muted">
                    <i class="bi bi-info-circle me-1"></i>
                    Rekening merupakan kelompok anggaran, sedangkan komponen merupakan rincian isi belanja.
                    Total anggaran mengacu pada nilai total dokumen RKA.
                </small>
            </div>

        </div>

    </div>

@endsection
