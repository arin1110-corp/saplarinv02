@extends('ModulPerencanaan.layouts.app')

@section('title', 'Tugas Saya | SAPLARIN')

@section('content')

    <div class="page-heading">
        <div>
            <div class="page-title">Tugas Saya</div>
            <div class="page-description">
                Daftar subkegiatan yang didelegasikan kepada Anda.
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="rka-summary">
                <div class="rka-summary-icon bg-blue-soft text-primary">
                    <i class="bi bi-clipboard-check"></i>
                </div>
                <div>
                    <div class="rka-summary-label">DELEGASI AKTIF</div>
                    <div class="rka-summary-value">{{ $delegasi->count() }}</div>
                    <div class="rka-summary-caption">Subkegiatan yang ditugaskan</div>
                </div>
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-header">
            <div>
                <div class="section-title">Subkegiatan yang Ditugaskan</div>
                <div class="section-caption">Daftar pekerjaan Anda</div>
            </div>

            <span class="rka-count">{{ $delegasi->count() }} Tugas</span>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>NO</th>
                        <th>SUBKEGIATAN</th>
                        <th>INSTRUKSI</th>
                        <th>BATAS WAKTU</th>
                        <th class="text-center">AKSI</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($delegasi as $index => $item)
                        <tr>
                            <td>{{ $index + 1 }}</td>

                            <td>
                                <div class="fw-bold small">
                                    {{ $item->saplarin_perencanaan_delegasi_nama_sub_kegiatan }}
                                </div>
                                <small class="text-muted">
                                    UID:
                                    {{ $item->saplarin_perencanaan_delegasi_sub_kegiatan_uid }}
                                </small>
                            </td>

                            <td class="small">
                                {{ $item->saplarin_perencanaan_delegasi_catatan ?: 'Tidak ada instruksi khusus.' }}
                            </td>

                            <td class="small">
                                {{ $item->saplarin_perencanaan_delegasi_tanggal_selesai?->format('d/m/Y') ?? 'Tidak dibatasi' }}
                            </td>

                            <td class="text-center">
                                <a href="{{ route('perencanaan.tugas.detail', $item->saplarin_perencanaan_delegasi_id) }}"
                                    class="btn btn-sm btn-primary">
                                    Buka <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <i class="bi bi-inbox fs-2 text-muted d-block mb-2"></i>

                                <div class="fw-semibold">
                                    Belum ada tugas yang didelegasikan.
                                </div>

                                <div class="text-muted small mt-1">
                                    Hubungi Admin Perencanaan untuk mendapatkan penugasan.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection
