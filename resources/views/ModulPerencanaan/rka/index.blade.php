@extends('ModulPerencanaan.layouts.app')

@section('content')
    <div class="container-fluid py-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Data RKA</h4>
                <p class="text-muted mb-0">Dokumen RKA dan riwayat perubahannya</p>
            </div>

            <a href="{{ route('perencanaan.rka.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-lg me-1"></i> Import RKA
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form method="GET" class="row g-2">
                    <div class="col-md-5">
                        <select name="unit_kerja" class="form-select">
                            <option value="">Semua Unit Kerja</option>
                            @foreach ($unitKerja as $unit)
                                <option value="{{ $unit }}" @selected(request('unit_kerja') == $unit)>
                                    {{ $unit }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-3">
                        <input type="number" name="tahun" class="form-control" placeholder="Tahun Anggaran"
                            value="{{ request('tahun') }}">
                    </div>

                    <div class="col-md-4">
                        <button class="btn btn-dark">Filter</button>
                        <a href="{{ route('perencanaan.rka.index') }}" class="btn btn-outline-secondary">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No</th>
                            <th>Unit Kerja</th>
                            <th>Sub Kegiatan</th>
                            <th>Tahun</th>
                            <th>Versi</th>
                            <th class="text-end">Total Anggaran</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($data as $i => $item)
                            <tr>
                                <td>{{ $data->firstItem() + $i }}</td>
                                <td>{{ $item->saplarin_perencanaan_rka_unit_kerja }}</td>
                                <td>
                                    <div class="fw-semibold">
                                        {{ $item->sub_kegiatan_nama ?? '-' }}
                                    </div>
                                    <small class="text-muted">
                                        {{ $item->sub_kegiatan_kode ?? '' }}
                                    </small>
                                </td>
                                <td>{{ $item->saplarin_perencanaan_rka_tahun_anggaran }}</td>
                                <td>{{ $item->saplarin_perencanaan_rka_versi }}</td>
                                <td class="text-end">
                                    Rp {{ number_format($item->saplarin_perencanaan_rka_total_anggaran, 0, ',', '.') }}
                                </td>
                                <td>
                                    <span class="badge bg-warning text-dark">
                                        {{ ucfirst($item->saplarin_perencanaan_rka_status) }}
                                    </span>
                                </td>
                                <td>
                                    <a href="{{ route('perencanaan.rka.show', $item->saplarin_perencanaan_rka_uid) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 text-muted">
                                    Belum ada dokumen RKA yang diimpor.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="card-body">
                {{ $data->links() }}
            </div>
        </div>
    </div>
@endsection
