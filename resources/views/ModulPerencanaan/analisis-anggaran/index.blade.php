@extends('ModulPerencanaan.layouts.app')

@section('title', 'Analisis Anggaran | SAPLARIN')

@section('content')

    @php
        $rupiah = fn($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
        $angka = fn($nilai) => number_format((float) $nilai, 0, ',', '.');
        $persen = fn($nilai) => number_format((float) $nilai, 2, ',', '.') . '%';
    @endphp

    <style>
        .analysis-page {
            color: #26364d;
        }

        .analysis-card {
            background: #fff;
            border: 1px solid #e7edf5;
            border-radius: 14px;
            box-shadow: 0 3px 12px rgba(15, 42, 77, .035);
        }

        .analysis-heading {
            color: #17385f;
            font-weight: 800;
        }

        .analysis-muted {
            color: #8492a6;
            font-size: 12px;
        }

        .analysis-stat {
            padding: 20px;
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .analysis-stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            margin-bottom: 15px;
        }

        .stat-blue {
            background: #eaf3ff;
            color: #2878cf;
        }

        .stat-green {
            background: #e8f7ef;
            color: #24945a;
        }

        .stat-orange {
            background: #fff3e5;
            color: #d98728;
        }

        .stat-purple {
            background: #f1edff;
            color: #7956c8;
        }

        .analysis-label {
            color: #8492a6;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .6px;
            text-transform: uppercase;
        }

        .analysis-value {
            color: #17385f;
            font-size: 23px;
            font-weight: 850;
            margin-top: 7px;
            line-height: 1.3;
        }

        .analysis-panel-title {
            color: #193b63;
            font-size: 15px;
            font-weight: 800;
        }

        .analysis-panel-subtitle {
            color: #8996a8;
            font-size: 11px;
            margin-top: 3px;
        }

        .chart-row {
            margin-top: 17px;
        }

        .chart-label {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .chart-label-name {
            color: #52647b;
            font-weight: 650;
        }

        .chart-label-value {
            color: #193b63;
            font-weight: 750;
            white-space: nowrap;
        }

        .chart-track {
            width: 100%;
            height: 9px;
            background: #edf2f7;
            border-radius: 20px;
            overflow: hidden;
        }

        .chart-fill {
            height: 100%;
            background: #3985d5;
            border-radius: 20px;
            min-width: 2px;
        }

        .unit-row {
            padding: 13px 0;
            border-bottom: 1px solid #edf1f6;
        }

        .unit-row:last-child {
            border-bottom: 0;
        }

        .unit-name {
            color: #344860;
            font-size: 12px;
            font-weight: 700;
        }

        .unit-amount {
            color: #193b63;
            font-size: 12px;
            font-weight: 800;
        }

        .analysis-toolbar {
            padding: 18px 20px;
            border-bottom: 1px solid #edf1f6;
        }

        .analysis-tabs {
            display: inline-flex;
            gap: 5px;
            padding: 4px;
            background: #f0f4f8;
            border-radius: 9px;
        }

        .analysis-tab {
            border: 0;
            background: transparent;
            color: #708097;
            padding: 9px 15px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 750;
            transition: .2s;
        }

        .analysis-tab.active {
            background: #fff;
            color: #216fc0;
            box-shadow: 0 2px 6px rgba(20, 50, 80, .09);
        }

        .analysis-table {
            width: 100%;
            font-size: 12px;
            border-collapse: collapse;
        }

        .analysis-table th {
            background: #f8fafc;
            color: #7d8ba0;
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .3px;
            padding: 12px;
            white-space: nowrap;
            border-bottom: 1px solid #e9eef4;
        }

        .analysis-table td {
            padding: 12px;
            border-bottom: 1px solid #edf1f6;
            vertical-align: middle;
        }

        .analysis-table tbody tr:hover {
            background: #fbfdff;
        }

        .table-main {
            color: #263f5e;
            font-weight: 750;
        }

        .table-sub {
            color: #8a97a9;
            font-size: 10px;
            margin-top: 4px;
        }

        .table-amount {
            color: #193b63;
            font-weight: 800;
            white-space: nowrap;
        }

        .table-code {
            color: #2878cf;
            font-weight: 750;
            white-space: nowrap;
        }

        .table-progress {
            height: 6px;
            background: #edf1f6;
            border-radius: 20px;
            overflow: hidden;
            min-width: 70px;
        }

        .table-progress>div {
            height: 100%;
            background: #3985d5;
            border-radius: 20px;
        }

        .detail-row {
            background: #f8fafc;
        }

        .detail-wrapper {
            padding: 15px 20px;
        }

        .detail-title {
            color: #52647b;
            font-size: 11px;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .detail-table {
            width: 100%;
            font-size: 11px;
        }

        .detail-table th {
            color: #8794a6;
            font-size: 10px;
            text-transform: uppercase;
            padding: 8px;
            background: #f1f5f9;
        }

        .detail-table td {
            padding: 9px 8px;
            border-bottom: 1px solid #e9eef4;
        }

        .badge-category {
            display: inline-block;
            background: #edf4fc;
            color: #3477b9;
            border-radius: 5px;
            padding: 5px 8px;
            font-size: 10px;
            font-weight: 750;
        }

        .empty-state {
            padding: 55px 20px;
            text-align: center;
            color: #8492a6;
        }

        .empty-state i {
            font-size: 35px;
            display: block;
            margin-bottom: 12px;
        }

        .filter-label {
            font-size: 11px;
            color: #63738a;
            font-weight: 750;
            margin-bottom: 7px;
        }

        @media(max-width: 768px) {
            .analysis-value {
                font-size: 19px;
            }

            .analysis-stat {
                padding: 15px;
            }

            .analysis-toolbar {
                padding: 14px;
            }

            .analysis-tab {
                padding: 8px 10px;
            }
        }
    </style>

    <div class="analysis-page">

        {{-- HEADER --}}
        <div class="page-heading mb-4">
            <div>
                <div class="page-title">Analisis Anggaran</div>
                <div class="page-description">
                    Rekapitulasi dan analisis distribusi anggaran berdasarkan subkegiatan
                    dan porsi belanja.
                </div>
            </div>
        </div>

        {{-- FILTER --}}
        <div class="analysis-card mb-4">
            <form method="GET" class="p-3">
                <div class="row g-3 align-items-end">

                    <div class="col-md-3">
                        <label class="filter-label">Tahun Anggaran</label>
                        <select name="tahun" class="form-select">
                            @for ($y = date('Y') - 1; $y <= date('Y') + 3; $y++)
                                <option value="{{ $y }}" @selected($tahun == $y)>
                                    {{ $y }}
                                </option>
                            @endfor
                        </select>
                    </div>

                    <div class="col-md-5">
                        <label class="filter-label">Unit Kerja</label>
                        <select name="unit_kerja" class="form-select">
                            <option value="">Semua Unit Kerja</option>
                            @foreach ($unitKerja as $unit)
                                <option value="{{ $unit }}" @selected($unitFilter == $unit)>
                                    {{ $unit }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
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

        {{-- REKAP GLOBAL --}}
        <div class="mb-3">
            <div class="analysis-panel-title">Ringkasan Anggaran</div>
            <div class="analysis-panel-subtitle">
                Rekapitulasi keseluruhan data RKA terverifikasi tahun {{ $tahun }}
                @if ($unitFilter)
                    — {{ $unitFilter }}
                @else
                    — Seluruh Unit Kerja
                @endif
            </div>
        </div>

        <div class="row g-3 mb-4">

            <div class="col-xl-3 col-md-6">
                <div class="analysis-card analysis-stat">
                    <div class="analysis-stat-icon stat-blue">
                        <i class="bi bi-wallet2"></i>
                    </div>
                    <div class="analysis-label">Total Anggaran</div>
                    <div class="analysis-value">{{ $rupiah($totalAnggaran) }}</div>
                    <div class="analysis-muted mt-2">
                        Total rekening belanja
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="analysis-card analysis-stat">
                    <div class="analysis-stat-icon stat-green">
                        <i class="bi bi-file-earmark-check"></i>
                    </div>
                    <div class="analysis-label">Dokumen RKA</div>
                    <div class="analysis-value">{{ $angka($totalDokumen) }}</div>
                    <div class="analysis-muted mt-2">
                        Dokumen terverifikasi
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="analysis-card analysis-stat">
                    <div class="analysis-stat-icon stat-orange">
                        <i class="bi bi-diagram-3"></i>
                    </div>
                    <div class="analysis-label">Subkegiatan</div>
                    <div class="analysis-value">{{ $angka($jumlahSubKegiatan) }}</div>
                    <div class="analysis-muted mt-2">
                        Subkegiatan teridentifikasi
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="analysis-card analysis-stat">
                    <div class="analysis-stat-icon stat-purple">
                        <i class="bi bi-list-columns"></i>
                    </div>
                    <div class="analysis-label">Porsi Belanja</div>
                    <div class="analysis-value">{{ $angka($jumlahPorsi) }}</div>
                    <div class="analysis-muted mt-2">
                        Kode rekening lengkap unik
                    </div>
                </div>
            </div>

        </div>

        {{-- GRAFIK DAN REKAP UNIT --}}
        <div class="row g-3 mb-4">

            <div class="col-lg-7">
                <div class="analysis-card h-100 p-4">
                    <div class="analysis-panel-title">
                        Komposisi Anggaran
                    </div>
                    <div class="analysis-panel-subtitle">
                        Distribusi anggaran berdasarkan klasifikasi uraian rekening
                    </div>

                    @forelse ($analisisKategori as $kategori)
                        <div class="chart-row">
                            <div class="chart-label">
                                <span class="chart-label-name">
                                    {{ $kategori['nama'] }}
                                </span>
                                <span class="chart-label-value">
                                    {{ $rupiah($kategori['total']) }}
                                    <span class="analysis-muted">
                                        ({{ $persen($kategori['persentase']) }})
                                    </span>
                                </span>
                            </div>

                            <div class="chart-track">
                                <div class="chart-fill" style="width: {{ min(100, $kategori['persentase']) }}%">
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <i class="bi bi-bar-chart"></i>
                            Belum ada data klasifikasi anggaran.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="col-lg-5">
                <div class="analysis-card h-100 p-4">
                    <div class="analysis-panel-title">
                        Distribusi Per Unit Kerja
                    </div>
                    <div class="analysis-panel-subtitle">
                        Total anggaran berdasarkan unit kerja
                    </div>

                    @forelse ($analisisUnit as $namaUnit => $unit)
                        @php
                            $persenUnit = $totalAnggaran > 0 ? ($unit['total'] / $totalAnggaran) * 100 : 0;
                        @endphp

                        <div class="unit-row">
                            <div class="d-flex justify-content-between gap-2 mb-2">
                                <div class="unit-name">{{ $namaUnit }}</div>
                                <div class="unit-amount">{{ $rupiah($unit['total']) }}</div>
                            </div>

                            <div class="chart-track">
                                <div class="chart-fill" style="width: {{ min(100, $persenUnit) }}%">
                                </div>
                            </div>

                            <div class="analysis-muted mt-1">
                                {{ $persen($persenUnit) }}
                                &nbsp;·&nbsp;
                                {{ $angka($unit['dokumen']) }} dokumen
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <i class="bi bi-building"></i>
                            Belum ada data unit kerja.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        {{-- ANALISIS DETAIL --}}
        <div class="analysis-card mb-4">

            <div class="analysis-toolbar">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

                    <div>
                        <div class="analysis-panel-title">Analisis Detail Anggaran</div>
                        <div class="analysis-panel-subtitle">
                            Pilih tampilan analisis berdasarkan subkegiatan atau porsi belanja
                        </div>
                    </div>

                    <div class="analysis-tabs">
                        <button type="button" class="analysis-tab active" data-analysis-tab="subkegiatan">
                            <i class="bi bi-diagram-3 me-1"></i>
                            Per Subkegiatan
                        </button>

                        <button type="button" class="analysis-tab" data-analysis-tab="porsi">
                            <i class="bi bi-list-columns me-1"></i>
                            Per Porsi Belanja
                        </button>
                    </div>

                </div>
            </div>

            {{-- TAB PER SUBKEGIATAN --}}
            <div id="analysis-subkegiatan" class="analysis-content">

                <div class="p-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div>
                            <div class="analysis-panel-title">Rincian Per Subkegiatan</div>
                            <div class="analysis-panel-subtitle">
                                Total anggaran dan rekening yang membentuk setiap subkegiatan
                            </div>
                        </div>

                        <span class="badge bg-light text-primary border">
                            {{ $angka(count($analisisSubKegiatan)) }} Subkegiatan
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="analysis-table">
                            <thead>
                                <tr>
                                    <th style="width:45px;">No.</th>
                                    <th>Unit Kerja</th>
                                    <th>Subkegiatan</th>
                                    <th class="text-end">Jumlah Anggaran</th>
                                    <th style="width:160px;">Proporsi</th>
                                    <th class="text-center">Rincian</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($analisisSubKegiatan as $i => $sub)
                                    @php
                                        $idSub = 'sub-' . md5($sub['unit'] . $sub['kode'] . $i);
                                    @endphp

                                    <tr>
                                        <td>{{ $i + 1 }}</td>

                                        <td>
                                            <div class="table-main">{{ $sub['unit'] }}</div>
                                        </td>

                                        <td>
                                            <div class="table-code">{{ $sub['kode'] }}</div>
                                            <div class="table-main mt-1">{{ $sub['nama'] }}</div>
                                        </td>

                                        <td class="text-end">
                                            <span class="table-amount">
                                                {{ $rupiah($sub['total']) }}
                                            </span>
                                        </td>

                                        <td>
                                            <div class="table-progress">
                                                <div style="width: {{ min(100, $sub['persentase']) }}%"></div>
                                            </div>
                                            <div class="analysis-muted mt-1">
                                                {{ $persen($sub['persentase']) }}
                                            </div>
                                        </td>

                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="collapse" data-bs-target="#{{ $idSub }}">
                                                <i class="bi bi-eye me-1"></i>
                                                Rekening
                                            </button>
                                        </td>
                                    </tr>

                                    <tr class="detail-row">
                                        <td colspan="6" class="p-0">
                                            <div class="collapse" id="{{ $idSub }}">
                                                <div class="detail-wrapper">
                                                    <div class="detail-title">
                                                        RINCIAN REKENING — {{ $sub['kode'] }}
                                                    </div>

                                                    <div class="table-responsive">
                                                        <table class="detail-table">
                                                            <thead>
                                                                <tr>
                                                                    <th style="width:45px;">No.</th>
                                                                    <th>Kode Rekening</th>
                                                                    <th>Uraian</th>
                                                                    <th>Klasifikasi</th>
                                                                    <th class="text-end">Jumlah</th>
                                                                </tr>
                                                            </thead>

                                                            <tbody>
                                                                @foreach ($sub['rekening'] as $j => $rekening)
                                                                    <tr>
                                                                        <td>{{ $j + 1 }}</td>
                                                                        <td class="table-code">
                                                                            {{ $rekening['kode'] }}
                                                                        </td>
                                                                        <td>{{ $rekening['uraian'] }}</td>
                                                                        <td>
                                                                            <span class="badge-category">
                                                                                {{ $rekening['kategori'] }}
                                                                            </span>
                                                                        </td>
                                                                        <td class="text-end table-amount">
                                                                            {{ $rupiah($rekening['total']) }}
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>

                                @empty
                                    <tr>
                                        <td colspan="6">
                                            <div class="empty-state">
                                                <i class="bi bi-inbox"></i>
                                                Belum ada data subkegiatan.
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- TAB PER PORSI BELANJA --}}
            <div id="analysis-porsi" class="analysis-content" style="display:none;">

                <div class="p-3">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div>
                            <div class="analysis-panel-title">Rincian Per Porsi Belanja</div>
                            <div class="analysis-panel-subtitle">
                                Pengelompokan berdasarkan kode rekening lengkap lintas subkegiatan
                            </div>
                        </div>

                        <span class="badge bg-light text-primary border">
                            {{ $angka(count($analisisPorsi)) }} Porsi Belanja
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="analysis-table">
                            <thead>
                                <tr>
                                    <th style="width:45px;">No.</th>
                                    <th>Kode Rekening</th>
                                    <th>Uraian Belanja</th>
                                    <th>Klasifikasi</th>
                                    <th class="text-end">Jumlah Anggaran</th>
                                    <th style="width:160px;">Proporsi</th>
                                    <th class="text-center">Rincian</th>
                                </tr>
                            </thead>

                            <tbody>
                                @forelse ($analisisPorsi as $i => $porsi)
                                    @php
                                        $idPorsi = 'porsi-' . md5($porsi['kode'] . $i);
                                    @endphp

                                    <tr>
                                        <td>{{ $i + 1 }}</td>

                                        <td class="table-code">
                                            {{ $porsi['kode'] }}
                                        </td>

                                        <td>
                                            <div class="table-main">{{ $porsi['uraian'] }}</div>
                                        </td>

                                        <td>
                                            <span class="badge-category">
                                                {{ $porsi['kategori'] }}
                                            </span>
                                        </td>

                                        <td class="text-end">
                                            <span class="table-amount">
                                                {{ $rupiah($porsi['total']) }}
                                            </span>
                                        </td>

                                        <td>
                                            <div class="table-progress">
                                                <div style="width: {{ min(100, $porsi['persentase']) }}%"></div>
                                            </div>
                                            <div class="analysis-muted mt-1">
                                                {{ $persen($porsi['persentase']) }}
                                            </div>
                                        </td>

                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="collapse" data-bs-target="#{{ $idPorsi }}">
                                                <i class="bi bi-eye me-1"></i>
                                                Subkegiatan
                                            </button>
                                        </td>
                                    </tr>

                                    <tr class="detail-row">
                                        <td colspan="7" class="p-0">
                                            <div class="collapse" id="{{ $idPorsi }}">
                                                <div class="detail-wrapper">
                                                    <div class="detail-title">
                                                        DISTRIBUSI PORSI BELANJA KE SUBKEGIATAN
                                                    </div>

                                                    <div class="table-responsive">
                                                        <table class="detail-table">
                                                            <thead>
                                                                <tr>
                                                                    <th style="width:45px;">No.</th>
                                                                    <th>Unit Kerja</th>
                                                                    <th>Kode Subkegiatan</th>
                                                                    <th>Nama Subkegiatan</th>
                                                                    <th class="text-end">Jumlah</th>
                                                                </tr>
                                                            </thead>

                                                            <tbody>
                                                                @foreach ($porsi['sub_kegiatan'] as $j => $sub)
                                                                    <tr>
                                                                        <td>{{ $j + 1 }}</td>
                                                                        <td>{{ $sub['unit'] }}</td>
                                                                        <td class="table-code">
                                                                            {{ $sub['kode'] }}
                                                                        </td>
                                                                        <td>{{ $sub['nama'] }}</td>
                                                                        <td class="text-end table-amount">
                                                                            {{ $rupiah($sub['total']) }}
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>

                                @empty
                                    <tr>
                                        <td colspan="7">
                                            <div class="empty-state">
                                                <i class="bi bi-inbox"></i>
                                                Belum ada data porsi belanja.
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const tabs = document.querySelectorAll('[data-analysis-tab]');
            const contents = {
                subkegiatan: document.getElementById('analysis-subkegiatan'),
                porsi: document.getElementById('analysis-porsi')
            };

            tabs.forEach(function(tab) {
                tab.addEventListener('click', function() {
                    const target = this.dataset.analysisTab;

                    tabs.forEach(function(item) {
                        item.classList.remove('active');
                    });

                    this.classList.add('active');

                    Object.keys(contents).forEach(function(key) {
                        contents[key].style.display = key === target ? 'block' : 'none';
                    });
                });
            });
        });
    </script>

@endsection
