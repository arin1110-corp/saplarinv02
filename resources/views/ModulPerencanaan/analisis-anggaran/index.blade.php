@extends('ModulPerencanaan.layouts.app')

@section('title', 'Analisis Anggaran | SAPLARIN')

@section('content')

    @php
        $rupiah = fn($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');

        $persen = fn($nilai) => number_format((float) $nilai, 2, ',', '.') . '%';
    @endphp

    <style>
        .analysis-page {
            color: #24344d;
        }

        .analysis-card {
            background: #fff;
            border: 1px solid #e7edf5;
            border-radius: 13px;
            box-shadow: 0 3px 12px rgba(15, 42, 77, .035);
        }

        .analysis-stat {
            padding: 20px;
            height: 100%;
        }

        .analysis-label {
            color: #8290a5;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .5px;
            text-transform: uppercase;
        }

        .analysis-value {
            color: #12345b;
            font-size: 25px;
            font-weight: 800;
            margin-top: 7px;
        }

        .analysis-section {
            padding: 20px;
            border-bottom: 1px solid #edf1f6;
        }

        .analysis-section:last-child {
            border-bottom: 0;
        }

        .analysis-category {
            border: 1px solid #e8edf4;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 12px;
        }

        .analysis-category-header {
            padding: 15px 18px;
            background: #f7f9fc;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .analysis-category-title {
            font-weight: 750;
            color: #193b63;
        }

        .analysis-progress {
            height: 7px;
            border-radius: 20px;
            background: #edf1f6;
            overflow: hidden;
        }

        .analysis-progress>div {
            height: 100%;
            border-radius: 20px;
            background: #2878cf;
        }

        .analysis-table {
            width: 100%;
            font-size: 12px;
        }

        .analysis-table th {
            color: #77869b;
            background: #f8fafc;
            font-size: 10px;
            text-transform: uppercase;
            padding: 11px 10px;
            white-space: nowrap;
        }

        .analysis-table td {
            padding: 11px 10px;
            border-bottom: 1px solid #edf1f6;
            vertical-align: middle;
        }

        .analysis-amount {
            font-weight: 750;
            color: #193b63;
            white-space: nowrap;
        }

        .analysis-detail {
            background: #fbfcfe;
            padding: 14px;
            border-radius: 8px;
            margin: 10px 0;
        }

        .analysis-toggle {
            border: 1px solid #dce5f0;
            background: #fff;
            color: #24496f;
            border-radius: 8px;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 650;
        }

        .analysis-toggle.active {
            background: #2878cf;
            border-color: #2878cf;
            color: #fff;
        }

        .analysis-sub-item {
            border: 1px solid #e8edf4;
            border-radius: 9px;
            padding: 15px;
            margin-bottom: 12px;
        }

        .analysis-sub-item:last-child {
            margin-bottom: 0;
        }

        .analysis-sub-heading {
            color: #193b63;
            font-weight: 750;
        }

        .analysis-unit-label {
            display: inline-block;
            font-size: 10px;
            color: #64748b;
            background: #f1f5f9;
            padding: 3px 8px;
            border-radius: 5px;
            margin-top: 5px;
        }

        @media(max-width: 768px) {
            .analysis-value {
                font-size: 21px;
            }

            .analysis-section {
                padding: 14px;
            }
        }
    </style>

    <div class="analysis-page">

        {{-- HEADER --}}
        <div class="page-heading mb-4">
            <div>
                <div class="page-title">Analisis Anggaran</div>
                <div class="page-description">
                    Analisis komposisi dan distribusi anggaran berdasarkan rekening
                    belanja dan subkegiatan dari RKA terverifikasi.
                </div>
            </div>
        </div>

        {{-- FILTER --}}
        <div class="analysis-card mb-4">
            <form method="GET" class="p-3">
                <div class="row g-3 align-items-end">

                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">
                            Tahun Anggaran
                        </label>

                        <select name="tahun" class="form-select">
                            @for ($y = date('Y') - 1; $y <= date('Y') + 3; $y++)
                                <option value="{{ $y }}" @selected($tahun == $y)>
                                    {{ $y }}
                                </option>
                            @endfor
                        </select>
                    </div>

                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">
                            Unit Kerja
                        </label>

                        <select name="unit_kerja" class="form-select">
                            <option value="" @selected($unitFilter === '')>
                                Semua Unit Kerja
                            </option>

                            @foreach ($unitKerja as $unit)
                                <option value="{{ $unit }}" @selected($unitFilter === $unit)>
                                    {{ $unit }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4 d-flex gap-2">
                        <button class="btn btn-primary px-4">
                            <i class="bi bi-funnel me-1"></i>
                            Tampilkan
                        </button>

                        <a href="{{ route('perencanaan.analisis-anggaran.index') }}" class="btn btn-light border">
                            Reset
                        </a>
                    </div>

                </div>
            </form>
        </div>

        {{-- RINGKASAN --}}
        <div class="row g-3 mb-4">

            <div class="col-md-8">
                <div class="analysis-card analysis-stat">
                    <div class="analysis-label">
                        Total Anggaran Terverifikasi
                    </div>

                    <div class="analysis-value">
                        {{ $rupiah($totalAnggaran) }}
                    </div>

                    <small class="text-muted">
                        {{ $unitFilter !== '' ? $unitFilter : 'Seluruh Unit Kerja' }}
                        · Tahun Anggaran {{ $tahun }}
                    </small>
                </div>
            </div>

            <div class="col-md-4">
                <div class="analysis-card analysis-stat">
                    <div class="analysis-label">
                        Jumlah Dokumen RKA
                    </div>

                    <div class="analysis-value">
                        {{ number_format($totalDokumen, 0, ',', '.') }}
                    </div>

                    <small class="text-muted">
                        Dokumen terverifikasi
                    </small>
                </div>
            </div>

        </div>

        @if ($totalAnggaran > 0)

            {{-- KOMPOSISI PORSI BELANJA --}}
            <div class="analysis-card mb-4">

                <div class="analysis-section">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                        <div>
                            <h5 class="fw-bold mb-1">
                                Komposisi Porsi Belanja
                            </h5>

                            <small class="text-muted">
                                {{ $unitFilter !== '' ? $unitFilter : 'Gabungan seluruh unit kerja' }}
                            </small>
                        </div>

                        <div class="text-end">
                            <div class="analysis-label">Total Anggaran</div>
                            <div class="analysis-value fs-5">
                                {{ $rupiah($totalAnggaran) }}
                            </div>
                        </div>
                    </div>

                    @foreach ($kategori as $dataKategori)
                        <div class="mb-4">

                            <div class="d-flex justify-content-between align-items-center gap-3 mb-2">

                                <div class="analysis-category-title">
                                    {{ $dataKategori['nama'] }}
                                </div>

                                <div class="text-end">
                                    <div class="analysis-amount">
                                        {{ $rupiah($dataKategori['total']) }}
                                    </div>

                                    <small class="text-primary fw-bold">
                                        {{ $persen($dataKategori['persentase']) }}
                                    </small>
                                </div>

                            </div>

                            <div class="analysis-progress">
                                <div style="width: {{ min(100, $dataKategori['persentase']) }}%"></div>
                            </div>

                        </div>
                    @endforeach

                </div>

            </div>

            {{-- RINCIAN ANGARAN --}}
            <div class="analysis-card">

                <div class="analysis-section">

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">

                        <div>
                            <h5 class="fw-bold mb-1">
                                Rincian Anggaran
                            </h5>

                            <small class="text-muted">
                                Pilih dasar pengelompokan rincian anggaran
                            </small>
                        </div>

                        <div class="d-flex gap-2 flex-wrap">

                            <button type="button" class="analysis-toggle active" id="btnPerSub"
                                onclick="ubahTampilanAnalisis('sub')">

                                <i class="bi bi-list-ul me-1"></i>
                                Per Subkegiatan
                            </button>

                            <button type="button" class="analysis-toggle" id="btnPerPorsi"
                                onclick="ubahTampilanAnalisis('porsi')">

                                <i class="bi bi-pie-chart me-1"></i>
                                Per Porsi Belanja
                            </button>

                        </div>

                    </div>

                    {{-- ================================================= --}}
                    {{-- TAMPILAN PER SUBKEGIATAN --}}
                    {{-- ================================================= --}}

                    <div id="tampilanPerSub">

                        @forelse ($subKegiatan as $i => $sub)
                            @php
                                $idSub = 'sub-' . md5($sub['unit_kerja'] . $sub['kode'] . $i);
                            @endphp

                            <div class="analysis-sub-item">

                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                                    <div style="flex:1; min-width:220px;">

                                        <div class="analysis-sub-heading">
                                            {{ $sub['nama'] }}
                                        </div>

                                        <small class="text-muted">
                                            {{ $sub['kode'] }}
                                        </small>

                                        @if ($unitFilter === '')
                                            <div>
                                                <span class="analysis-unit-label">
                                                    {{ $sub['unit_kerja'] }}
                                                </span>
                                            </div>
                                        @endif

                                    </div>

                                    <div class="text-end">
                                        <div class="analysis-amount">
                                            {{ $rupiah($sub['total']) }}
                                        </div>

                                        <small class="text-primary fw-bold">
                                            {{ $persen($sub['persentase']) }}
                                            dari total anggaran
                                        </small>
                                    </div>

                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse"
                                        data-bs-target="#{{ $idSub }}">

                                        Rincian
                                    </button>

                                </div>

                                <div class="analysis-progress mt-3">
                                    <div style="width: {{ min(100, $sub['persentase']) }}%"></div>
                                </div>

                                <div class="collapse" id="{{ $idSub }}">

                                    <div class="analysis-detail mt-3">

                                        <div class="small fw-bold text-muted mb-3">
                                            KOMPOSISI PORSI BELANJA SUBKEGIATAN
                                        </div>

                                        <div class="table-responsive">

                                            <table class="analysis-table">

                                                <thead>
                                                    <tr>
                                                        <th>Porsi Belanja</th>
                                                        <th class="text-end">Anggaran</th>
                                                        <th class="text-end">Persentase Subkegiatan</th>
                                                        <th></th>
                                                    </tr>
                                                </thead>

                                                <tbody>

                                                    @foreach ($sub['kategori'] as $j => $dataKategori)
                                                        @php
                                                            $idKategoriSub = 'sub-kategori-' . md5($idSub . $j);

                                                            $persenKategoriSub =
                                                                $sub['total'] > 0
                                                                    ? ($dataKategori['total'] / $sub['total']) * 100
                                                                    : 0;
                                                        @endphp

                                                        <tr>
                                                            <td class="fw-semibold">
                                                                {{ $dataKategori['nama'] }}
                                                            </td>

                                                            <td class="text-end analysis-amount">
                                                                {{ $rupiah($dataKategori['total']) }}
                                                            </td>

                                                            <td class="text-end">
                                                                {{ $persen($persenKategoriSub) }}
                                                            </td>

                                                            <td class="text-end">
                                                                <button type="button" class="btn btn-sm btn-light border"
                                                                    data-bs-toggle="collapse"
                                                                    data-bs-target="#{{ $idKategoriSub }}">
                                                                    Rekening
                                                                </button>
                                                            </td>
                                                        </tr>

                                                        <tr>
                                                            <td colspan="4" class="p-0 border-0">

                                                                <div class="collapse" id="{{ $idKategoriSub }}">

                                                                    <div class="px-3 pb-3">

                                                                        <table class="analysis-table">

                                                                            <thead>
                                                                                <tr>
                                                                                    <th>Kode Rekening</th>
                                                                                    <th>Uraian Rekening</th>
                                                                                    <th class="text-end">Anggaran</th>
                                                                                </tr>
                                                                            </thead>

                                                                            <tbody>

                                                                                @foreach ($dataKategori['rekening'] as $rekening)
                                                                                    <tr>
                                                                                        <td>
                                                                                            {{ $rekening['kode'] }}
                                                                                        </td>

                                                                                        <td>
                                                                                            {{ $rekening['uraian'] }}
                                                                                        </td>

                                                                                        <td
                                                                                            class="text-end analysis-amount">
                                                                                            {{ $rupiah($rekening['total']) }}
                                                                                        </td>
                                                                                    </tr>
                                                                                @endforeach

                                                                            </tbody>

                                                                        </table>

                                                                    </div>

                                                                </div>

                                                            </td>
                                                        </tr>
                                                    @endforeach

                                                </tbody>

                                            </table>

                                        </div>

                                    </div>

                                </div>

                            </div>

                        @empty

                            <div class="text-center py-4 text-muted">
                                Belum ada data subkegiatan.
                            </div>
                        @endforelse

                    </div>

                    {{-- ================================================= --}}
                    {{-- TAMPILAN PER PORSI BELANJA --}}
                    {{-- ================================================= --}}

                    <div id="tampilanPerPorsi" style="display:none;">

                        @foreach ($kategori as $i => $dataKategori)
                            @php
                                $idPorsi = 'porsi-' . md5($dataKategori['nama'] . $i);
                            @endphp

                            <div class="analysis-sub-item">

                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                                    <div style="flex:1; min-width:220px;">

                                        <div class="analysis-sub-heading">
                                            {{ $dataKategori['nama'] }}
                                        </div>

                                        <small class="text-muted">
                                            Rincian penggunaan berdasarkan subkegiatan
                                        </small>

                                    </div>

                                    <div class="text-end">
                                        <div class="analysis-amount">
                                            {{ $rupiah($dataKategori['total']) }}
                                        </div>

                                        <small class="text-primary fw-bold">
                                            {{ $persen($dataKategori['persentase']) }}
                                            dari total anggaran
                                        </small>
                                    </div>

                                    <button type="button" class="btn btn-sm btn-outline-primary"
                                        data-bs-toggle="collapse" data-bs-target="#{{ $idPorsi }}">

                                        Rincian
                                    </button>

                                </div>

                                <div class="analysis-progress mt-3">
                                    <div style="width: {{ min(100, $dataKategori['persentase']) }}%"></div>
                                </div>

                                <div class="collapse" id="{{ $idPorsi }}">

                                    <div class="analysis-detail mt-3">

                                        <div class="small fw-bold text-muted mb-3">
                                            RINCIAN PER SUBKEGIATAN
                                        </div>

                                        <div class="table-responsive">

                                            <table class="analysis-table">

                                                <thead>
                                                    <tr>
                                                        <th style="width:45px;">No</th>
                                                        <th>Subkegiatan</th>
                                                        <th class="text-end">Anggaran</th>
                                                        <th class="text-end">Porsi Kategori</th>
                                                        <th></th>
                                                    </tr>
                                                </thead>

                                                <tbody>

                                                    @foreach ($dataKategori['sub_kegiatan'] as $j => $sub)
                                                        @php
                                                            $idRekening = 'rekening-' . md5($idPorsi . $j);

                                                            $persenSubKategori =
                                                                $dataKategori['total'] > 0
                                                                    ? ($sub['total'] / $dataKategori['total']) * 100
                                                                    : 0;
                                                        @endphp

                                                        <tr>

                                                            <td>{{ $j + 1 }}</td>

                                                            <td>
                                                                <div class="fw-semibold">
                                                                    {{ $sub['nama'] }}
                                                                </div>

                                                                <small class="text-muted">
                                                                    {{ $sub['kode'] }}
                                                                </small>

                                                                @if ($unitFilter === '')
                                                                    <div>
                                                                        <span class="analysis-unit-label">
                                                                            {{ $sub['unit_kerja'] }}
                                                                        </span>
                                                                    </div>
                                                                @endif
                                                            </td>

                                                            <td class="text-end analysis-amount">
                                                                {{ $rupiah($sub['total']) }}
                                                            </td>

                                                            <td class="text-end">
                                                                {{ $persen($persenSubKategori) }}
                                                            </td>

                                                            <td class="text-end">
                                                                <button type="button" class="btn btn-sm btn-light border"
                                                                    data-bs-toggle="collapse"
                                                                    data-bs-target="#{{ $idRekening }}">
                                                                    Rekening
                                                                </button>
                                                            </td>

                                                        </tr>

                                                        <tr>
                                                            <td colspan="5" class="p-0 border-0">

                                                                <div class="collapse" id="{{ $idRekening }}">

                                                                    <div class="px-3 pb-3">

                                                                        <table class="analysis-table">

                                                                            <thead>
                                                                                <tr>
                                                                                    <th>Kode Rekening</th>
                                                                                    <th>Uraian Rekening</th>
                                                                                    <th class="text-end">Anggaran</th>
                                                                                </tr>
                                                                            </thead>

                                                                            <tbody>

                                                                                @foreach ($sub['rekening'] as $rekening)
                                                                                    <tr>
                                                                                        <td>
                                                                                            {{ $rekening['kode'] }}
                                                                                        </td>

                                                                                        <td>
                                                                                            {{ $rekening['uraian'] }}
                                                                                        </td>

                                                                                        <td
                                                                                            class="text-end analysis-amount">
                                                                                            {{ $rupiah($rekening['total']) }}
                                                                                        </td>
                                                                                    </tr>
                                                                                @endforeach

                                                                            </tbody>

                                                                        </table>

                                                                    </div>

                                                                </div>

                                                            </td>
                                                        </tr>
                                                    @endforeach

                                                </tbody>

                                            </table>

                                        </div>

                                    </div>

                                </div>

                            </div>
                        @endforeach

                    </div>

                </div>

            </div>
        @else
            <div class="analysis-card text-center py-5">

                <i class="bi bi-bar-chart-line fs-1 text-muted"></i>

                <h6 class="fw-bold mt-3">
                    Belum Ada Data Anggaran
                </h6>

                <p class="text-muted mb-0">
                    Belum ditemukan rekening dari RKA terverifikasi
                    untuk unit kerja dan tahun anggaran yang dipilih.
                </p>

            </div>

        @endif

    </div>

    <script>
        function ubahTampilanAnalisis(mode) {

            const tampilanSub = document.getElementById('tampilanPerSub');
            const tampilanPorsi = document.getElementById('tampilanPerPorsi');

            const btnSub = document.getElementById('btnPerSub');
            const btnPorsi = document.getElementById('btnPerPorsi');

            if (mode === 'sub') {
                tampilanSub.style.display = 'block';
                tampilanPorsi.style.display = 'none';

                btnSub.classList.add('active');
                btnPorsi.classList.remove('active');
            } else {
                tampilanSub.style.display = 'none';
                tampilanPorsi.style.display = 'block';

                btnSub.classList.remove('active');
                btnPorsi.classList.add('active');
            }
        }
    </script>

@endsection
