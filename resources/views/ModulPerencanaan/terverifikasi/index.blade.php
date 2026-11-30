@extends('ModulPerencanaan.layouts.app')

@section('title', 'Perencanaan Terverifikasi | SAPLARIN')

@section('content')

    <style>
        .verified-page {
            color: #263b56;
        }

        .verified-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 22px;
        }

        .verified-title {
            font-size: 21px;
            font-weight: 800;
            color: #102f5f;
        }

        .verified-subtitle {
            color: #8998ab;
            font-size: 11px;
            margin-top: 5px;
        }

        .verified-card {
            background: #fff;
            border: 1px solid #e7edf5;
            border-radius: 11px;
            box-shadow: 0 3px 12px rgba(15, 42, 77, .035);
            overflow: hidden;
        }

        .verified-summary {
            padding: 18px;
            height: 100%;
        }

        .verified-summary-label {
            color: #8291a7;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
        }

        .verified-summary-value {
            font-size: 23px;
            font-weight: 850;
            color: #12345b;
            margin-top: 8px;
        }

        .verified-filter {
            padding: 16px 18px;
            border-bottom: 1px solid #edf1f6;
            display: flex;
            align-items: end;
            flex-wrap: wrap;
            gap: 12px;
        }

        .verified-filter label {
            display: block;
            font-size: 10px;
            color: #718198;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .verified-filter .form-select {
            min-width: 180px;
            font-size: 12px;
        }

        .verified-table {
            min-width: 950px;
            margin-bottom: 0;
        }

        .verified-table thead th {
            background: #f5f8fc;
            color: #718198;
            font-size: 10px;
            font-weight: 800;
            padding: 13px;
            white-space: nowrap;
        }

        .verified-table tbody td {
            padding: 13px;
            font-size: 11px;
            border-bottom: 1px solid #edf1f6;
            vertical-align: middle;
        }

        .verified-table tbody tr:hover {
            background: #f8fbff;
        }

        .unit-heading {
            background: #edf4fc;
            color: #174b80;
            font-weight: 800;
            font-size: 11px;
            padding: 12px 15px;
            border-top: 1px solid #dce7f3;
        }

        .subkode {
            color: #2364a5;
            font-weight: 800;
            white-space: nowrap;
        }

        .subnama {
            color: #294462;
            font-weight: 700;
        }

        .verified-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: #e4f6ed;
            color: #168453;
            padding: 5px 9px;
            border-radius: 6px;
            font-size: 9px;
            font-weight: 800;
            white-space: nowrap;
        }

        .btn-view-detail {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 11px;
            border-radius: 6px;
            background: #edf4ff;
            color: #2164b1;
            text-decoration: none;
            font-size: 10px;
            font-weight: 750;
            white-space: nowrap;
        }

        .btn-view-detail:hover {
            background: #2164b1;
            color: #fff;
        }

        .version-label {
            color: #64748b;
            background: #f1f5f9;
            padding: 4px 7px;
            border-radius: 5px;
            font-size: 9px;
            font-weight: 700;
        }

        .empty-state {
            text-align: center;
            padding: 55px 20px;
        }

        .empty-state i {
            color: #b5c2d2;
            font-size: 35px;
        }
    </style>

    <div class="container-fluid verified-page py-4">

        {{-- HEADER --}}
        <div class="verified-header">
            <div>
                <div class="verified-title">
                    <i class="bi bi-file-earmark-check text-success me-2"></i>
                    Perencanaan Terverifikasi
                </div>

                <div class="verified-subtitle">
                    Daftar dokumen perencanaan yang telah disetujui dan ditetapkan.
                </div>
            </div>

            <a href="{{ route('perencanaan.dashboard') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>
                Dashboard
            </a>
        </div>

        {{-- RINGKASAN --}}
        <div class="row g-3 mb-4">

            <div class="col-md-6">
                <div class="verified-card verified-summary">
                    <div class="verified-summary-label">
                        <i class="bi bi-file-earmark-check me-1"></i>
                        Total Dokumen Terverifikasi
                    </div>

                    <div class="verified-summary-value">
                        {{ number_format($totalDokumen) }}
                    </div>

                    <small class="text-muted">
                        Dokumen tahun anggaran {{ $tahun }}
                    </small>
                </div>
            </div>

            <div class="col-md-6">
                <div class="verified-card verified-summary">
                    <div class="verified-summary-label">
                        <i class="bi bi-wallet2 me-1"></i>
                        Total Pagu Terverifikasi
                    </div>

                    <div class="verified-summary-value">
                        Rp {{ number_format($totalPagu, 0, ',', '.') }}
                    </div>

                    <small class="text-muted">
                        Akumulasi nilai dokumen yang ditampilkan
                    </small>
                </div>
            </div>

        </div>

        {{-- DAFTAR --}}
        <div class="verified-card">

            {{-- FILTER --}}
            <form method="GET" action="{{ route('perencanaan.terverifikasi.index') }}" class="verified-filter">

                <div>
                    <label for="tahun">Tahun Anggaran</label>

                    <select name="tahun" id="tahun" class="form-select form-select-sm">
                        @foreach ($daftarTahun as $itemTahun)
                            <option value="{{ $itemTahun }}" {{ (int) $itemTahun === (int) $tahun ? 'selected' : '' }}>
                                {{ $itemTahun }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="unit_kerja">Unit Kerja</label>

                    <select name="unit_kerja" id="unit_kerja" class="form-select form-select-sm">
                        <option value="">Semua Unit Kerja</option>

                        @foreach ($unitKerja as $itemUnit)
                            <option value="{{ $itemUnit }}" {{ $unitTerpilih === $itemUnit ? 'selected' : '' }}>
                                {{ $itemUnit }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-funnel me-1"></i>
                    Terapkan Filter
                </button>

                <a href="{{ route('perencanaan.terverifikasi.index') }}" class="btn btn-outline-secondary btn-sm">
                    Reset
                </a>

            </form>

            @if ($daftar->isNotEmpty())

                @php
                    $kelompokUnit = $daftar->groupBy('unit_kerja');
                @endphp

                @foreach ($kelompokUnit as $namaUnit => $daftarUnit)
                    <div class="unit-heading">
                        <i class="bi bi-building me-2"></i>
                        {{ $namaUnit }}
                        <span class="float-end">
                            {{ $daftarUnit->count() }} dokumen
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table verified-table align-middle">

                            <thead>
                                <tr>
                                    <th class="text-center" style="width:50px;">NO</th>
                                    <th style="width:160px;">KODE SUB KEGIATAN</th>
                                    <th>SUB KEGIATAN</th>
                                    <th class="text-center">VERSI</th>
                                    <th class="text-end">PAGU ANGGARAN</th>
                                    <th class="text-center">STATUS</th>
                                    <th class="text-center">TANGGAL VERIFIKASI</th>
                                    <th class="text-center">AKSI</th>
                                </tr>
                            </thead>

                            <tbody>
                                @foreach ($daftarUnit as $i => $item)
                                    <tr>
                                        <td class="text-center text-muted">
                                            {{ $i + 1 }}
                                        </td>

                                        <td>
                                            <span class="subkode">
                                                {{ $item->sub_kegiatan_kode ?? '-' }}
                                            </span>
                                        </td>

                                        <td>
                                            <div class="subnama">
                                                {{ $item->sub_kegiatan_nama ?? 'Sub kegiatan tidak ditemukan' }}
                                            </div>

                                            <small class="text-muted">
                                                {{ $item->nama_file }}
                                            </small>
                                        </td>

                                        <td class="text-center">
                                            <span class="version-label">
                                                {{ $item->versi ?: 'Versi 1' }}
                                            </span>
                                        </td>

                                        <td class="text-end fw-bold text-nowrap">
                                            Rp {{ number_format($item->total_anggaran, 0, ',', '.') }}
                                        </td>

                                        <td class="text-center">
                                            <span class="verified-badge">
                                                <i class="bi bi-check-circle-fill"></i>
                                                TERVERIFIKASI
                                            </span>
                                        </td>

                                        <td class="text-center text-nowrap">
                                            @if ($item->tanggal_verifikasi)
                                                {{ \Carbon\Carbon::parse($item->tanggal_verifikasi)->format('d/m/Y H:i') }}
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>

                                        <td class="text-center">
                                            <a href="{{ route('perencanaan.terverifikasi.show', $item->uid) }}"
                                                class="btn-view-detail">
                                                <i class="bi bi-eye"></i>
                                                Lihat Rincian
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>

                        </table>
                    </div>
                @endforeach
            @else
                <div class="empty-state">
                    <i class="bi bi-folder2-open"></i>

                    <h6 class="fw-bold mt-3 mb-1">
                        Belum Ada Perencanaan Terverifikasi
                    </h6>

                    <p class="text-muted small mb-3">
                        Tidak ditemukan dokumen RKA berstatus Terverifikasi
                        pada filter yang dipilih.
                    </p>

                    <a href="{{ route('perencanaan.rka.index') }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i>
                        Buka Data RKA
                    </a>
                </div>

            @endif

        </div>

    </div>

@endsection
