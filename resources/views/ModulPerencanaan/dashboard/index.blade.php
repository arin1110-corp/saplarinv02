@extends('ModulPerencanaan.layouts.app')

@section('title', 'Dashboard Perencanaan | SAPLARIN')

@section('content')

    @php
        $formatRupiah = fn($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');

        $statusList = [
            [
                'nama' => 'Terverifikasi',
                'jumlah' => $rkaTerverifikasi,
                'warna' => '#16a36a',
                'ikon' => 'bi-check-circle',
            ],
            [
                'nama' => 'Menunggu Verifikasi',
                'jumlah' => $rkaMenungguVerifikasi,
                'warna' => '#e9a23b',
                'ikon' => 'bi-clock-history',
            ],
            [
                'nama' => 'Perlu Perbaikan',
                'jumlah' => $rkaPerluPerbaikan,
                'warna' => '#2497c7',
                'ikon' => 'bi-pencil-square',
            ],
            [
                'nama' => 'Ditolak',
                'jumlah' => $rkaDitolak,
                'warna' => '#dc5252',
                'ikon' => 'bi-x-circle',
            ],
        ];

        $statusClass = [
            'Terverifikasi' => 'status-success',
            'Menunggu Verifikasi' => 'status-warning',
            'Perlu Perbaikan' => 'status-info',
            'Ditolak' => 'status-danger',
        ];
    @endphp

    <div class="dashboard-page">

        {{-- HEADER --}}
        <div class="dashboard-heading">
            <div>
                <div class="page-title">Dashboard Perencanaan</div>
                <div class="page-description">
                    Monitoring pengelolaan RKA, pagu anggaran, dan proses verifikasi perangkat daerah.
                </div>
            </div>

            <form action="{{ route('perencanaan.dashboard') }}" method="GET" class="year-filter">
                <label for="tahun">Tahun Anggaran</label>

                <select name="tahun" id="tahun" onchange="this.form.submit()">
                    @foreach ($daftarTahun as $tahun)
                        <option value="{{ $tahun }}" {{ (int) $tahun === (int) $tahunAnggaran ? 'selected' : '' }}>
                            {{ $tahun }}
                        </option>
                    @endforeach
                </select>
            </form>
        </div>

        {{-- WELCOME --}}
        <div class="dashboard-banner">
            <div class="banner-content">
                <div class="banner-eyebrow">SISTEM ADMINISTRASI DAN PERENCANAAN TERINTEGRASI</div>

                <h2>Monitoring Perencanaan Anggaran</h2>

                <p>
                    Pantau dokumen RKA, perkembangan verifikasi, dan distribusi pagu
                    anggaran seluruh unit kerja Dinas Kebudayaan Provinsi Bali.
                </p>

                <div class="banner-info">
                    <span><i class="bi bi-calendar3"></i> Tahun Anggaran {{ $tahunAnggaran }}</span>
                    <span><i class="bi bi-file-earmark-check"></i> {{ number_format($totalRKA) }} Dokumen RKA</span>
                </div>
            </div>

            <div class="banner-decoration">
                <i class="bi bi-bar-chart-line-fill"></i>
            </div>
        </div>

        {{-- STATISTIK UTAMA --}}
        <div class="row g-3 mb-4">

            <div class="col-xl-3 col-md-6">
                <div class="metric-card metric-blue">
                    <div class="metric-top">
                        <div>
                            <div class="metric-label">TOTAL DOKUMEN RKA</div>
                            <div class="metric-value">{{ number_format($totalRKA) }}</div>
                            <div class="metric-caption">Dokumen terdaftar pada sistem</div>
                        </div>
                        <div class="metric-icon"><i class="bi bi-file-earmark-text"></i></div>
                    </div>
                    <div class="metric-bottom">
                        <span>Dokumen tahun {{ $tahunAnggaran }}</span>
                        <i class="bi bi-files"></i>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="metric-card metric-purple">
                    <div class="metric-top">
                        <div>
                            <div class="metric-label">TOTAL PAGU RKA</div>
                            <div class="metric-value currency">{{ $formatRupiah($totalPagu) }}</div>
                            <div class="metric-caption">Akumulasi nilai dokumen RKA</div>
                        </div>
                        <div class="metric-icon"><i class="bi bi-wallet2"></i></div>
                    </div>
                    <div class="metric-bottom">
                        <span>Nilai anggaran terdaftar</span>
                        <i class="bi bi-calculator"></i>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="metric-card metric-green">
                    <div class="metric-top">
                        <div>
                            <div class="metric-label">RKA TERVERIFIKASI</div>
                            <div class="metric-value">{{ number_format($rkaTerverifikasi) }}</div>
                            <div class="metric-caption">{{ $persentaseVerifikasi }}% dari seluruh dokumen</div>
                        </div>
                        <div class="metric-icon"><i class="bi bi-shield-check"></i></div>
                    </div>
                    <div class="metric-bottom">
                        <span>Sudah disetujui Admin Full</span>
                        <i class="bi bi-check-circle"></i>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6">
                <div class="metric-card metric-orange">
                    <div class="metric-top">
                        <div>
                            <div class="metric-label">MENUNGGU VERIFIKASI</div>
                            <div class="metric-value">{{ number_format($rkaMenungguVerifikasi) }}</div>
                            <div class="metric-caption">Dokumen menunggu pemeriksaan</div>
                        </div>
                        <div class="metric-icon"><i class="bi bi-hourglass-split"></i></div>
                    </div>
                    <div class="metric-bottom">
                        <span>Perlu tindak lanjut</span>
                        <i class="bi bi-arrow-right-circle"></i>
                    </div>
                </div>
            </div>

        </div>

        {{-- PAGU TERVERIFIKASI DAN PROGRES --}}
        <div class="row g-3 mb-4">

            <div class="col-xl-7">
                <div class="dashboard-panel h-100">
                    <div class="panel-heading">
                        <div>
                            <h6>Realisasi Verifikasi Dokumen</h6>
                            <p>Perkembangan pemeriksaan dokumen RKA</p>
                        </div>
                        <span class="panel-icon"><i class="bi bi-graph-up-arrow"></i></span>
                    </div>

                    <div class="panel-content">

                        <div class="progress-summary">
                            <div>
                                <div class="progress-title">Persentase RKA Terverifikasi</div>
                                <div class="progress-number">{{ $persentaseVerifikasi }}%</div>
                            </div>

                            <div class="progress-count">
                                {{ number_format($rkaTerverifikasi) }}
                                <span>/ {{ number_format($totalRKA) }} dokumen</span>
                            </div>
                        </div>

                        <div class="progress-track">
                            <div class="progress-fill" style="width: {{ min(100, $persentaseVerifikasi) }}%">
                            </div>
                        </div>

                        <div class="progress-legend">
                            <span>
                                <i class="legend-dot green"></i>
                                Terverifikasi ({{ $rkaTerverifikasi }})
                            </span>

                            <span>
                                <i class="legend-dot orange"></i>
                                Menunggu ({{ $rkaMenungguVerifikasi }})
                            </span>

                            <span>
                                <i class="legend-dot blue"></i>
                                Perlu Perbaikan ({{ $rkaPerluPerbaikan }})
                            </span>

                            <span>
                                <i class="legend-dot red"></i>
                                Ditolak ({{ $rkaDitolak }})
                            </span>
                        </div>

                        <div class="verified-budget">
                            <div class="verified-budget-icon">
                                <i class="bi bi-patch-check-fill"></i>
                            </div>

                            <div>
                                <div class="verified-budget-label">TOTAL PAGU TERVERIFIKASI</div>
                                <div class="verified-budget-value">{{ $formatRupiah($paguTerverifikasi) }}</div>
                                <small>Akumulasi nilai dokumen dengan status Terverifikasi</small>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <div class="col-xl-5">
                <div class="dashboard-panel h-100">
                    <div class="panel-heading">
                        <div>
                            <h6>Komposisi Status RKA</h6>
                            <p>Distribusi dokumen berdasarkan status</p>
                        </div>
                        <span class="panel-icon"><i class="bi bi-pie-chart"></i></span>
                    </div>

                    <div class="panel-content status-list">

                        @foreach ($statusList as $status)
                            @php
                                $persentase = $totalRKA > 0 ? ($status['jumlah'] / $totalRKA) * 100 : 0;
                            @endphp

                            <div class="status-item">
                                <div class="status-item-top">
                                    <div class="status-name">
                                        <span class="status-symbol" style="background: {{ $status['warna'] }}">
                                            <i class="bi {{ $status['ikon'] }}"></i>
                                        </span>
                                        {{ $status['nama'] }}
                                    </div>

                                    <div class="status-total">
                                        {{ number_format($status['jumlah']) }}
                                        <small>{{ number_format($persentase, 1) }}%</small>
                                    </div>
                                </div>

                                <div class="status-track">
                                    <div style="width: {{ min(100, $persentase) }}%; background: {{ $status['warna'] }}">
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <div class="status-footer">
                            <span>Total dokumen</span>
                            <strong>{{ number_format($totalRKA) }}</strong>
                        </div>

                    </div>
                </div>
            </div>

        </div>

        {{-- REKAP UNIT KERJA --}}
        <div class="dashboard-panel mb-4">

            <div class="panel-heading">
                <div>
                    <h6>Rekapitulasi RKA per Unit Kerja</h6>
                    <p>Distribusi dokumen dan pagu anggaran masing-masing unit kerja</p>
                </div>

                <a href="{{ route('perencanaan.rka.index') }}" class="panel-action">
                    Lihat Semua RKA <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table dashboard-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 45px">NO</th>
                            <th>UNIT KERJA</th>
                            <th class="text-center">TOTAL RKA</th>
                            <th class="text-end">TOTAL PAGU</th>
                            <th class="text-center">TERVERIFIKASI</th>
                            <th class="text-center">MENUNGGU</th>
                            <th class="text-center">PERBAIKAN</th>
                            <th class="text-center">DITOLAK</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($rekapUnitKerja as $i => $unit)
                            <tr>
                                <td class="text-muted">{{ $i + 1 }}</td>

                                <td>
                                    <div class="unit-name">{{ $unit->unit_kerja }}</div>
                                </td>

                                <td class="text-center">
                                    <span class="unit-count">{{ number_format($unit->total_rka) }}</span>
                                </td>

                                <td class="text-end fw-bold text-dark text-nowrap">
                                    {{ $formatRupiah($unit->total_pagu) }}
                                </td>

                                <td class="text-center">
                                    <span class="mini-status success">{{ $unit->terverifikasi }}</span>
                                </td>

                                <td class="text-center">
                                    <span class="mini-status warning">{{ $unit->menunggu_verifikasi }}</span>
                                </td>

                                <td class="text-center">
                                    <span class="mini-status info">{{ $unit->perlu_perbaikan }}</span>
                                </td>

                                <td class="text-center">
                                    <span class="mini-status danger">{{ $unit->ditolak }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot>
                        <tr>
                            <td colspan="2" class="text-end">TOTAL</td>
                            <td class="text-center">{{ number_format($totalRKA) }}</td>
                            <td class="text-end">{{ $formatRupiah($totalPagu) }}</td>
                            <td class="text-center">{{ $rkaTerverifikasi }}</td>
                            <td class="text-center">{{ $rkaMenungguVerifikasi }}</td>
                            <td class="text-center">{{ $rkaPerluPerbaikan }}</td>
                            <td class="text-center">{{ $rkaDitolak }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="table-note">
                <i class="bi bi-info-circle me-1"></i>
                Rekap berdasarkan unit kerja dan status dokumen RKA pada tahun anggaran {{ $tahunAnggaran }}.
            </div>

        </div>

        {{-- DOKUMEN TERBARU --}}
        <div class="dashboard-panel">

            <div class="panel-heading">
                <div>
                    <h6>Dokumen RKA Terbaru</h6>
                    <p>Daftar dokumen yang terakhir diimpor ke SAPLARIN</p>
                </div>

                <a href="{{ route('perencanaan.rka.index') }}" class="panel-action">
                    Seluruh Dokumen <i class="bi bi-arrow-right"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table class="table dashboard-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 50px">NO</th>
                            <th>NAMA DOKUMEN</th>
                            <th>UNIT KERJA</th>
                            <th class="text-end">TOTAL PAGU</th>
                            <th class="text-center">STATUS</th>
                            <th>TANGGAL IMPORT</th>
                            <th class="text-center">AKSI</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($rkaTerbaru as $i => $rka)
                            <tr>
                                <td class="text-muted">{{ $i + 1 }}</td>

                                <td>
                                    <div class="document-name">
                                        <i class="bi bi-file-earmark-pdf"></i>
                                        <span>{{ $rka->saplarin_perencanaan_rka_nama_file ?: 'Dokumen RKA' }}</span>
                                    </div>
                                </td>

                                <td>{{ $rka->saplarin_perencanaan_rka_unit_kerja }}</td>

                                <td class="text-end fw-bold text-nowrap">
                                    {{ $formatRupiah($rka->saplarin_perencanaan_rka_total_anggaran) }}
                                </td>

                                <td class="text-center">
                                    <span
                                        class="status-badge {{ $statusClass[$rka->saplarin_perencanaan_rka_status] ?? 'status-secondary' }}">
                                        {{ $rka->saplarin_perencanaan_rka_status ?: 'Belum Ada Status' }}
                                    </span>
                                </td>

                                <td class="text-nowrap">
                                    @if ($rka->saplarin_perencanaan_rka_tanggal_import)
                                        {{ \Carbon\Carbon::parse($rka->saplarin_perencanaan_rka_tanggal_import)->format('d/m/Y H:i') }}
                                    @else
                                        -
                                    @endif
                                </td>

                                <td class="text-center">
                                    <a href="{{ route('perencanaan.rka.show', $rka->saplarin_perencanaan_rka_uid) }}"
                                        class="btn-detail" title="Lihat detail">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="empty-icon">
                                        <i class="bi bi-folder2-open"></i>
                                    </div>
                                    <div class="fw-bold mt-2">Belum Ada Dokumen RKA</div>
                                    <div class="text-muted small mt-1">
                                        Belum terdapat dokumen RKA untuk tahun anggaran {{ $tahunAnggaran }}.
                                    </div>
                                    <a href="{{ route('perencanaan.rka.index') }}" class="btn btn-primary btn-sm mt-3">
                                        Buka Data RKA
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>

    </div>

@endsection

@push('styles')
    <style>
        .dashboard-page {
            color: #263b56;
            padding-bottom: 25px;
        }

        .dashboard-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
        }

        .page-title {
            font-size: 21px;
            font-weight: 800;
            color: #102f5f;
        }

        .page-description {
            font-size: 11px;
            color: #8796aa;
            margin-top: 5px;
        }

        .year-filter {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fff;
            border: 1px solid #e5ebf3;
            border-radius: 9px;
            padding: 7px 12px;
        }

        .year-filter label {
            font-size: 10px;
            font-weight: 800;
            color: #7d8da3;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .year-filter select {
            border: 0;
            outline: none;
            color: #1559a5;
            font-size: 12px;
            font-weight: 800;
            background: transparent;
            cursor: pointer;
        }

        /* BANNER */

        .dashboard-banner {
            min-height: 175px;
            background: linear-gradient(110deg, #102b50, #164d88 65%, #2675df);
            border-radius: 13px;
            padding: 27px 30px;
            color: #fff;
            position: relative;
            overflow: hidden;
            margin-bottom: 20px;
            box-shadow: 0 8px 20px rgba(16, 43, 80, .12);
        }

        .banner-content {
            position: relative;
            z-index: 2;
            max-width: 650px;
        }

        .banner-eyebrow {
            font-size: 9px;
            letter-spacing: 1.7px;
            font-weight: 800;
            color: #a9d0ff;
        }

        .dashboard-banner h2 {
            font-size: 23px;
            font-weight: 800;
            margin: 11px 0 8px;
        }

        .dashboard-banner p {
            color: #d3e5fb;
            font-size: 11px;
            line-height: 1.7;
            max-width: 550px;
            margin-bottom: 14px;
        }

        .banner-info {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            color: #e5f0ff;
            font-size: 10px;
        }

        .banner-info i {
            margin-right: 5px;
        }

        .banner-decoration {
            position: absolute;
            right: 8%;
            top: 50%;
            transform: translateY(-50%);
            width: 150px;
            height: 150px;
            display: grid;
            place-items: center;
            border: 1px solid rgba(255, 255, 255, .16);
            border-radius: 50%;
            color: rgba(255, 255, 255, .22);
            font-size: 76px;
        }

        /* METRIC CARDS */

        .metric-card {
            padding: 17px;
            background: #fff;
            border: 1px solid #e7edf5;
            border-radius: 11px;
            box-shadow: 0 3px 12px rgba(30, 55, 90, .035);
            height: 100%;
            transition: .2s;
        }

        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 18px rgba(30, 55, 90, .08);
        }

        .metric-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            min-height: 85px;
            gap: 8px;
        }

        .metric-label {
            color: #8291a7;
            font-size: 9px;
            font-weight: 800;
            letter-spacing: .6px;
        }

        .metric-value {
            color: #102f5f;
            font-size: 27px;
            font-weight: 850;
            margin-top: 9px;
            letter-spacing: -.8px;
        }

        .metric-value.currency {
            font-size: 17px;
            letter-spacing: -.4px;
            white-space: nowrap;
        }

        .metric-caption {
            color: #98a6b8;
            font-size: 9px;
            margin-top: 5px;
        }

        .metric-icon {
            width: 42px;
            height: 42px;
            flex-shrink: 0;
            border-radius: 11px;
            display: grid;
            place-items: center;
            font-size: 19px;
        }

        .metric-bottom {
            border-top: 1px solid #f0f3f8;
            margin-top: 12px;
            padding-top: 11px;
            display: flex;
            justify-content: space-between;
            color: #91a0b4;
            font-size: 9px;
        }

        .metric-blue .metric-icon {
            background: #eaf2ff;
            color: #2675df;
        }

        .metric-purple .metric-icon {
            background: #f0edff;
            color: #7861d8;
        }

        .metric-green .metric-icon {
            background: #e7f8f0;
            color: #2ca675;
        }

        .metric-orange .metric-icon {
            background: #fff2e5;
            color: #e99536;
        }

        /* PANELS */

        .dashboard-panel {
            background: #fff;
            border: 1px solid #e7edf5;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(15, 42, 77, .035);
        }

        .panel-heading {
            padding: 17px 20px;
            border-bottom: 1px solid #edf1f6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .panel-heading h6 {
            font-size: 13px;
            color: #102f5f;
            font-weight: 800;
            margin: 0 0 5px;
        }

        .panel-heading p {
            font-size: 10px;
            color: #91a0b4;
            margin: 0;
        }

        .panel-icon {
            color: #2675df;
            font-size: 19px;
        }

        .panel-content {
            padding: 20px;
        }

        .panel-action {
            color: #2675df;
            font-size: 10px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }

        .panel-action:hover {
            color: #124e9c;
        }

        /* PROGRESS */

        .progress-summary {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 10px;
        }

        .progress-title {
            font-size: 11px;
            color: #718198;
            font-weight: 700;
        }

        .progress-number {
            color: #102f5f;
            font-size: 31px;
            font-weight: 850;
            margin-top: 5px;
        }

        .progress-count {
            font-size: 12px;
            font-weight: 800;
            color: #1b5fae;
            text-align: right;
        }

        .progress-count span {
            display: block;
            font-size: 9px;
            color: #9aa7b8;
            font-weight: 500;
        }

        .progress-track {
            height: 10px;
            border-radius: 20px;
            background: #edf1f6;
            overflow: hidden;
            margin: 15px 0;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #2675df, #21a879);
            border-radius: 20px;
            transition: width .4s;
        }

        .progress-legend {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            font-size: 9px;
            color: #8291a7;
        }

        .legend-dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            margin-right: 4px;
        }

        .legend-dot.green {
            background: #16a36a;
        }

        .legend-dot.orange {
            background: #e9a23b;
        }

        .legend-dot.blue {
            background: #2497c7;
        }

        .legend-dot.red {
            background: #dc5252;
        }

        .verified-budget {
            display: flex;
            gap: 13px;
            align-items: center;
            padding: 15px;
            border-radius: 9px;
            background: #f0faf5;
            border: 1px solid #d9f0e4;
            margin-top: 20px;
        }

        .verified-budget-icon {
            width: 39px;
            height: 39px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            background: #d9f3e5;
            color: #16965f;
            border-radius: 10px;
            font-size: 18px;
        }

        .verified-budget-label {
            font-size: 9px;
            color: #5c9478;
            font-weight: 800;
        }

        .verified-budget-value {
            color: #16734d;
            font-size: 18px;
            font-weight: 850;
            margin: 3px 0;
        }

        .verified-budget small {
            color: #83a493;
            font-size: 9px;
        }

        /* STATUS */

        .status-list {
            padding-top: 14px;
        }

        .status-item {
            margin-bottom: 17px;
        }

        .status-item-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            gap: 10px;
        }

        .status-name {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 10px;
            color: #52647c;
            font-weight: 650;
        }

        .status-symbol {
            width: 25px;
            height: 25px;
            display: grid;
            place-items: center;
            color: #fff;
            border-radius: 7px;
            font-size: 11px;
        }

        .status-total {
            font-size: 12px;
            font-weight: 800;
            color: #253d5b;
            white-space: nowrap;
        }

        .status-total small {
            color: #9aa7b7;
            font-size: 9px;
            margin-left: 4px;
            font-weight: 500;
        }

        .status-track {
            height: 6px;
            background: #f0f3f7;
            border-radius: 20px;
            overflow: hidden;
        }

        .status-track>div {
            height: 100%;
            border-radius: 20px;
        }

        .status-footer {
            border-top: 1px solid #edf1f6;
            padding-top: 13px;
            display: flex;
            justify-content: space-between;
            color: #8291a7;
            font-size: 10px;
        }

        .status-footer strong {
            color: #102f5f;
        }

        /* TABLE */

        .dashboard-table {
            min-width: 850px;
            font-size: 11px;
        }

        .dashboard-table thead th {
            background: #f7f9fc;
            color: #7a8aa1;
            font-size: 9px;
            font-weight: 800;
            padding: 13px 12px;
            border-bottom: 1px solid #e7edf5;
            white-space: nowrap;
        }

        .dashboard-table tbody td {
            padding: 13px 12px;
            border-bottom: 1px solid #eff2f6;
            color: #52647c;
        }

        .dashboard-table tbody tr:hover {
            background: #f9fbfe;
        }

        .dashboard-table tfoot td {
            background: #edf4ff;
            color: #174b83;
            font-size: 10px;
            font-weight: 800;
            padding: 13px 12px;
            border-top: 1px solid #dce8f7;
        }

        .unit-name {
            color: #294462;
            font-weight: 700;
        }

        .unit-count {
            display: inline-block;
            min-width: 27px;
            padding: 4px 8px;
            border-radius: 6px;
            background: #edf4ff;
            color: #1d64b5;
            font-weight: 800;
        }

        .mini-status {
            display: inline-block;
            min-width: 25px;
            padding: 4px 7px;
            border-radius: 5px;
            font-size: 9px;
            font-weight: 800;
        }

        .mini-status.success {
            background: #e4f6ed;
            color: #168453;
        }

        .mini-status.warning {
            background: #fff3df;
            color: #bb791e;
        }

        .mini-status.info {
            background: #e5f4fb;
            color: #1683b2;
        }

        .mini-status.danger {
            background: #fdeaea;
            color: #c34242;
        }

        .table-note {
            padding: 12px 17px;
            background: #fafbfd;
            color: #92a0b2;
            font-size: 9px;
            border-top: 1px solid #edf1f6;
        }

        .document-name {
            display: flex;
            align-items: center;
            gap: 8px;
            max-width: 300px;
            color: #294462;
            font-weight: 700;
        }

        .document-name i {
            color: #dc5555;
            font-size: 16px;
            flex-shrink: 0;
        }

        .document-name span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 6px;
            font-size: 9px;
            font-weight: 750;
            white-space: nowrap;
        }

        .status-success {
            background: #e4f6ed;
            color: #168453;
        }

        .status-warning {
            background: #fff3df;
            color: #bb791e;
        }

        .status-info {
            background: #e5f4fb;
            color: #1683b2;
        }

        .status-danger {
            background: #fdeaea;
            color: #c34242;
        }

        .status-secondary {
            background: #edf0f4;
            color: #64748b;
        }

        .btn-detail {
            width: 29px;
            height: 29px;
            display: inline-grid;
            place-items: center;
            border-radius: 7px;
            background: #edf4ff;
            color: #2675df;
            text-decoration: none;
        }

        .btn-detail:hover {
            background: #2675df;
            color: #fff;
        }

        .empty-icon {
            font-size: 30px;
            color: #b4c1d1;
        }

        @media(max-width: 767px) {
            .dashboard-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .year-filter {
                width: 100%;
                justify-content: space-between;
            }

            .dashboard-banner {
                padding: 23px 20px;
            }

            .dashboard-banner h2 {
                font-size: 19px;
            }

            .banner-decoration {
                right: -60px;
                opacity: .5;
            }

            .metric-value.currency {
                font-size: 15px;
            }

            .panel-heading {
                padding: 14px;
            }

            .panel-content {
                padding: 15px;
            }

            .progress-legend {
                gap: 9px;
            }
        }
    </style>
@endpush
