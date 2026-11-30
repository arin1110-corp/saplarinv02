@extends('ModulPerencanaan.layouts.app')

@section('title', 'Rincian Perencanaan Terverifikasi | SAPLARIN')

@section('content')

    @php
        $totalAnggaran = (float) $rka->saplarin_perencanaan_rka_total_anggaran;
    @endphp

    <style>
        .verified-detail-page {
            color: #263b56;
        }

        .detail-card {
            background: #fff;
            border: 1px solid #e7edf5;
            border-radius: 11px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(15, 42, 77, .035);
        }

        .detail-card-header {
            padding: 17px 20px;
            border-bottom: 1px solid #edf1f6;
        }

        .detail-card-header h6 {
            color: #12345b;
            font-weight: 800;
            font-size: 13px;
            margin: 0 0 5px;
        }

        .detail-card-header small {
            color: #8998ab;
            font-size: 10px;
        }

        .detail-info {
            padding: 16px;
            border: 1px solid #edf1f6;
            border-radius: 9px;
            height: 100%;
        }

        .detail-info-label {
            font-size: 9px;
            color: #8493a8;
            font-weight: 800;
            text-transform: uppercase;
            margin-bottom: 7px;
        }

        .detail-info-value {
            font-size: 13px;
            font-weight: 700;
            color: #294462;
            overflow-wrap: anywhere;
        }

        .verified-total {
            background: #edf8f2;
            border: 1px solid #d8efe2;
            padding: 18px;
            border-radius: 10px;
        }

        .verified-total-label {
            color: #5c9478;
            font-size: 10px;
            font-weight: 800;
        }

        .verified-total-value {
            color: #16734d;
            font-size: 24px;
            font-weight: 850;
            margin-top: 5px;
        }

        .detail-table {
            min-width: 1100px;
            margin-bottom: 0;
        }

        .detail-table thead th {
            background: #f5f8fc;
            color: #718198;
            font-size: 10px;
            font-weight: 800;
            padding: 13px 12px;
            white-space: nowrap;
        }

        .detail-table tbody td {
            font-size: 11px;
            padding: 13px 12px;
            border-bottom: 1px solid #edf1f6;
            vertical-align: middle;
        }

        .detail-rekening td {
            background: #edf4fc;
            color: #254466;
            font-weight: 700;
        }

        .detail-komponen td {
            background: #fff;
            color: #475569;
        }

        .detail-komponen:hover td {
            background: #f5fbf7;
        }

        .detail-komponen-uraian {
            padding-left: 35px !important;
            position: relative;
        }

        .detail-komponen-uraian::before {
            content: '';
            position: absolute;
            left: 15px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dce9e2;
        }

        .detail-komponen-uraian::after {
            content: '';
            position: absolute;
            left: 15px;
            top: 50%;
            width: 12px;
            height: 2px;
            background: #a7cdb5;
        }

        .detail-badge {
            display: inline-block;
            padding: 5px 8px;
            border-radius: 6px;
            font-size: 9px;
            font-weight: 800;
            white-space: nowrap;
        }

        .detail-badge-rekening {
            background: #dceafa;
            color: #285b91;
        }

        .detail-badge-komponen {
            background: #e3f5e9;
            color: #23804b;
        }

        .detail-table tfoot td {
            background: #edf4ff;
            border-top: 2px solid #cbdcf5;
            padding: 18px 12px;
            font-weight: 800;
            color: #173f70;
        }

        .detail-total {
            color: #145bb5;
            font-size: 17px;
            white-space: nowrap;
        }
    </style>

    <div class="container-fluid verified-detail-page py-4">

        {{-- HEADER --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <div class="h5 fw-bold mb-1" style="color:#102f5f;">
                    Rincian Perencanaan Terverifikasi
                </div>

                <div class="small text-muted">
                    {{ $rka->saplarin_perencanaan_rka_unit_kerja }}
                    · Tahun Anggaran {{ $rka->saplarin_perencanaan_rka_tahun_anggaran }}
                </div>
            </div>

            <div class="d-flex gap-2">
                @if ($rka->saplarin_perencanaan_rka_file_path)
                    <a href="{{ $rka->saplarin_perencanaan_rka_file_path }}" target="_blank" rel="noopener noreferrer"
                        class="btn btn-primary btn-sm">
                        <i class="bi bi-file-earmark-pdf me-1"></i>
                        PDF Asli
                    </a>
                @endif

                <a href="{{ route('perencanaan.terverifikasi.index', [
                    'tahun' => $rka->saplarin_perencanaan_rka_tahun_anggaran,
                ]) }}"
                    class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i>
                    Kembali
                </a>
            </div>
        </div>

        {{-- IDENTITAS SUB KEGIATAN --}}
        <div class="detail-card mb-4">

            <div class="detail-card-header">
                <h6>
                    <i class="bi bi-list-task text-primary me-2"></i>
                    Identitas Perencanaan
                </h6>

                <small>Informasi subkegiatan dan dokumen RKA yang telah disetujui</small>
            </div>

            <div class="card-body p-3 p-md-4">

                <div class="row g-3">

                    <div class="col-lg-8">
                        <div class="detail-info">
                            <div class="detail-info-label">Nama Sub Kegiatan</div>

                            <div class="detail-info-value">
                                {{ $subKegiatan->sub_kegiatan_nama ?? 'Sub kegiatan tidak ditemukan' }}
                            </div>

                            <small class="text-muted">
                                Kode: {{ $subKegiatan->sub_kegiatan_kode ?? '-' }}
                            </small>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <div class="detail-info">
                            <div class="detail-info-label">Unit Kerja</div>

                            <div class="detail-info-value">
                                {{ $rka->saplarin_perencanaan_rka_unit_kerja }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="detail-info">
                            <div class="detail-info-label">Tahun Anggaran</div>
                            <div class="detail-info-value">
                                {{ $rka->saplarin_perencanaan_rka_tahun_anggaran }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="detail-info">
                            <div class="detail-info-label">Versi RKA</div>
                            <div class="detail-info-value">
                                {{ $rka->saplarin_perencanaan_rka_versi }}
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="detail-info">
                            <div class="detail-info-label">Status</div>
                            <div>
                                <span class="badge bg-success">
                                    <i class="bi bi-check-circle me-1"></i>
                                    TERVERIFIKASI
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <div class="detail-info">
                            <div class="detail-info-label">Tanggal Verifikasi</div>
                            <div class="detail-info-value">
                                @if ($rka->saplarin_perencanaan_rka_tanggal_verifikasi)
                                    {{ \Carbon\Carbon::parse($rka->saplarin_perencanaan_rka_tanggal_verifikasi)->format('d/m/Y H:i') }}
                                @else
                                    -
                                @endif
                            </div>
                        </div>
                    </div>

                </div>

                <div class="verified-total mt-3">
                    <div class="verified-total-label">
                        TOTAL ANGGARAN TERVERIFIKASI
                    </div>

                    <div class="verified-total-value">
                        Rp {{ number_format($totalAnggaran, 0, ',', '.') }}
                    </div>
                </div>

                @if ($rka->saplarin_perencanaan_rka_catatan_verifikasi)
                    <div class="alert alert-light border mt-3 mb-0">
                        <strong class="small">
                            <i class="bi bi-chat-left-text me-1"></i>
                            Catatan Verifikasi
                        </strong>

                        <div class="small mt-1">
                            {{ $rka->saplarin_perencanaan_rka_catatan_verifikasi }}
                        </div>
                    </div>
                @endif

            </div>
        </div>

        {{-- RINCIAN BELANJA --}}
        <div class="detail-card">

            <div class="detail-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6>
                        <i class="bi bi-table text-primary me-2"></i>
                        Rincian Belanja
                    </h6>

                    <small>Seluruh rekening dan komponen belanja pada dokumen terverifikasi</small>
                </div>

                <span class="badge bg-primary">
                    {{ $detail->count() }} Baris
                </span>
            </div>

            <div class="px-3 py-3 border-bottom">
                <div class="d-flex flex-wrap gap-3 small text-muted">
                    <span>
                        <span class="d-inline-block rounded me-1" style="width:9px;height:9px;background:#b8d2ef;"></span>
                        Rekening / Kelompok Belanja
                    </span>

                    <span>
                        <span class="d-inline-block rounded me-1" style="width:9px;height:9px;background:#9bd4ad;"></span>
                        Komponen / Isi Belanja
                    </span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table detail-table align-middle">

                    <thead>
                        <tr>
                            <th class="text-center">NO</th>
                            <th>KODE REKENING</th>
                            <th>URAIAN</th>
                            <th>JENIS</th>
                            <th class="text-end">KOEFISIEN</th>
                            <th>SATUAN</th>
                            <th class="text-end">HARGA</th>
                            <th class="text-end">JUMLAH</th>
                            <th>SPESIFIKASI</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($detail as $i => $item)
                            @php
                                $kode = trim((string) $item->saplarin_perencanaan_rka_detail_kode_rekening);

                                $jenis = strtolower(trim((string) $item->saplarin_perencanaan_rka_detail_jenis));

                                $isKomponen = $jenis === 'komponen';

                                $koefisien = (float) $item->saplarin_perencanaan_rka_detail_koefisien;
                                $harga = (float) $item->saplarin_perencanaan_rka_detail_harga;
                                $jumlah = (float) $item->saplarin_perencanaan_rka_detail_jumlah;
                            @endphp

                            <tr class="{{ $isKomponen ? 'detail-komponen' : 'detail-rekening' }}">

                                <td class="text-center text-muted">
                                    {{ $i + 1 }}
                                </td>

                                <td class="{{ $isKomponen ? 'text-muted' : 'fw-bold' }}">
                                    {{ $kode ?: '-' }}
                                </td>

                                <td class="{{ $isKomponen ? 'detail-komponen-uraian' : 'fw-bold' }}">
                                    {{ $item->saplarin_perencanaan_rka_detail_uraian }}
                                </td>

                                <td>
                                    @if ($isKomponen)
                                        <span class="detail-badge detail-badge-komponen">
                                            <i class="bi bi-box-seam me-1"></i>
                                            KOMPONEN
                                        </span>
                                    @else
                                        <span class="detail-badge detail-badge-rekening">
                                            <i class="bi bi-folder2 me-1"></i>
                                            REKENING
                                        </span>
                                    @endif
                                </td>

                                <td class="text-end text-nowrap">
                                    {{ $isKomponen ? number_format($koefisien, 0, ',', '.') : '-' }}
                                </td>

                                <td class="text-nowrap">
                                    {{ $isKomponen ? ($item->saplarin_perencanaan_rka_detail_satuan ?: '-') : '-' }}
                                </td>

                                <td class="text-end text-nowrap">
                                    {{ $isKomponen && $harga > 0 ? number_format($harga, 0, ',', '.') : '-' }}
                                </td>

                                <td class="text-end fw-bold text-nowrap">
                                    {{ number_format($jumlah, 0, ',', '.') }}
                                </td>

                                <td>
                                    {{ $item->saplarin_perencanaan_rka_detail_spesifikasi ?: '-' }}
                                </td>

                            </tr>

                        @empty

                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    Belum ada rincian belanja.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>

                    @if ($detail->isNotEmpty())
                        <tfoot>
                            <tr>
                                <td colspan="7" class="text-end">
                                    TOTAL ANGGARAN
                                </td>

                                <td class="text-end">
                                    <span class="detail-total">
                                        Rp {{ number_format($totalAnggaran, 0, ',', '.') }}
                                    </span>
                                </td>

                                <td></td>
                            </tr>
                        </tfoot>
                    @endif

                </table>
            </div>

            <div class="p-3 bg-light border-top">
                <small class="text-muted">
                    <i class="bi bi-shield-check text-success me-1"></i>
                    Dokumen ini hanya menampilkan RKA dengan status Terverifikasi.
                    Data rincian ditampilkan sesuai hasil import dan verifikasi.
                </small>
            </div>

        </div>

    </div>

@endsection
