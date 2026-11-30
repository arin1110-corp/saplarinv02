@extends('ModulPerencanaan.layouts.app')

@section('title', 'Manajemen Delegasi | SAPLARIN')

@section('content')

    <div class="page-heading">
        <div>
            <div class="page-title">Manajemen Delegasi</div>
            <div class="page-description">
                Atur pembagian subkegiatan kepada operator Perencanaan.
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle me-2"></i>
            {{ session('success') }}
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

    <div class="row g-3">

        {{-- FORM DELEGASI --}}
        <div class="col-xl-4">
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <div class="section-title">Tambah Delegasi</div>
                        <div class="section-caption">Berikan tugas kepada operator</div>
                    </div>
                    <i class="bi bi-person-plus text-primary fs-5"></i>
                </div>

                <div class="panel-body">
                    <form action="{{ route('perencanaan.delegasi.store') }}" method="POST">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Operator</label>
                            <select name="saplarin_perencanaan_delegasi_user_id" class="form-select" required>
                                <option value="">-- Pilih Operator --</option>

                                @foreach ($operator as $user)
                                    <option value="{{ $user->user_id }}" @selected(old('saplarin_perencanaan_delegasi_user_id') == $user->user_id)>
                                        {{ $user->user_uid }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">UID Subkegiatan</label>
                            <input type="text" name="saplarin_perencanaan_delegasi_sub_kegiatan_uid" class="form-control"
                                value="{{ old('saplarin_perencanaan_delegasi_sub_kegiatan_uid') }}"
                                placeholder="UID subkegiatan" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nama Subkegiatan</label>
                            <input type="text" name="saplarin_perencanaan_delegasi_nama_sub_kegiatan"
                                class="form-control" value="{{ old('saplarin_perencanaan_delegasi_nama_sub_kegiatan') }}"
                                placeholder="Nama subkegiatan" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Catatan / Instruksi</label>
                            <textarea name="saplarin_perencanaan_delegasi_catatan" class="form-control" rows="3"
                                placeholder="Instruksi pekerjaan">{{ old('saplarin_perencanaan_delegasi_catatan') }}</textarea>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold small">Tanggal Mulai</label>
                                <input type="date" name="saplarin_perencanaan_delegasi_tanggal_mulai"
                                    class="form-control" value="{{ old('saplarin_perencanaan_delegasi_tanggal_mulai') }}">
                            </div>

                            <div class="col-6">
                                <label class="form-label fw-semibold small">Batas Waktu</label>
                                <input type="date" name="saplarin_perencanaan_delegasi_tanggal_selesai"
                                    class="form-control" value="{{ old('saplarin_perencanaan_delegasi_tanggal_selesai') }}">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-custom w-100">
                            <i class="bi bi-send me-1"></i> Berikan Delegasi
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- DAFTAR DELEGASI --}}
        <div class="col-xl-8">
            <div class="panel">
                <div class="panel-header">
                    <div>
                        <div class="section-title">Daftar Delegasi</div>
                        <div class="section-caption">Riwayat pembagian subkegiatan</div>
                    </div>

                    <span class="rka-count">{{ $delegasi->total() }} Data</span>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>OPERATOR</th>
                                <th>SUBKEGIATAN</th>
                                <th>MASA DELEGASI</th>
                                <th>STATUS</th>
                                <th class="text-center">AKSI</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse($delegasi as $item)
                                <tr>
                                    <td>
                                        <div class="fw-bold small">
                                            {{ $item->operator->user_uid ?? 'User tidak ditemukan' }}
                                        </div>
                                        <small class="text-muted">
                                            ID: {{ $item->saplarin_perencanaan_delegasi_user_id }}
                                        </small>
                                    </td>

                                    <td>
                                        <div class="fw-semibold small">
                                            {{ $item->saplarin_perencanaan_delegasi_nama_sub_kegiatan }}
                                        </div>
                                        <small class="text-muted">
                                            {{ $item->saplarin_perencanaan_delegasi_sub_kegiatan_uid }}
                                        </small>

                                        @if ($item->saplarin_perencanaan_delegasi_catatan)
                                            <div class="small text-muted mt-1">
                                                {{ $item->saplarin_perencanaan_delegasi_catatan }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="small">
                                        {{ $item->saplarin_perencanaan_delegasi_tanggal_mulai?->format('d/m/Y') ?? 'Tidak dibatasi' }}
                                        <br>
                                        <span class="text-muted">
                                            s.d.
                                            {{ $item->saplarin_perencanaan_delegasi_tanggal_selesai?->format('d/m/Y') ?? 'Tidak dibatasi' }}
                                        </span>
                                    </td>

                                    <td>
                                        @if ($item->saplarin_perencanaan_delegasi_status === 'aktif')
                                            <span class="badge bg-success-subtle text-success">Aktif</span>
                                        @elseif($item->saplarin_perencanaan_delegasi_status === 'selesai')
                                            <span class="badge bg-primary-subtle text-primary">Selesai</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary">
                                                Dicabut
                                            </span>
                                        @endif
                                    </td>

                                    <td class="text-center">
                                        @if ($item->saplarin_perencanaan_delegasi_status === 'aktif')
                                            <form method="POST"
                                                action="{{ route('perencanaan.delegasi.revoke', $item->saplarin_perencanaan_delegasi_id) }}"
                                                onsubmit="return confirm('Cabut delegasi ini?')">
                                                @csrf
                                                @method('PATCH')

                                                <button class="btn btn-sm btn-outline-danger" type="submit"
                                                    title="Cabut delegasi">
                                                    <i class="bi bi-x-circle"></i>
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                        Belum ada delegasi.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($delegasi->hasPages())
                    <div class="p-3 border-top">
                        {{ $delegasi->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

@endsection
