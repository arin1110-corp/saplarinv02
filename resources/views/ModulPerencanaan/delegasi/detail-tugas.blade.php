@extends('ModulPerencanaan.layouts.app')

@section('title', 'Detail Tugas | SAPLARIN')

@section('content')

    <div class="page-heading">
        <div>
            <div class="page-title">Detail Tugas</div>
            <div class="page-description">Informasi penugasan subkegiatan.</div>
        </div>

        <a href="{{ route('perencanaan.tugas.index') }}" class="btn btn-light border btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali
        </a>
    </div>

    <div class="panel">
        <div class="panel-body">

            <div class="text-muted small mb-2">NAMA SUBKEGIATAN</div>

            <h5 class="fw-bold">
                {{ $item->saplarin_perencanaan_delegasi_nama_sub_kegiatan }}
            </h5>

            <hr>

            <div class="row g-3">
                <div class="col-md-6">
                    <div class="text-muted small">UID SUBKEGIATAN</div>
                    <div class="fw-semibold">
                        {{ $item->saplarin_perencanaan_delegasi_sub_kegiatan_uid }}
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="text-muted small">STATUS</div>
                    <span class="badge bg-success">Delegasi Aktif</span>
                </div>

                <div class="col-md-6">
                    <div class="text-muted small">TANGGAL MULAI</div>
                    <div>
                        {{ $item->saplarin_perencanaan_delegasi_tanggal_mulai?->format('d/m/Y') ?? 'Tidak dibatasi' }}
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="text-muted small">BATAS WAKTU</div>
                    <div>
                        {{ $item->saplarin_perencanaan_delegasi_tanggal_selesai?->format('d/m/Y') ?? 'Tidak dibatasi' }}
                    </div>
                </div>

                <div class="col-12">
                    <div class="text-muted small">CATATAN ADMIN</div>
                    <div>
                        {{ $item->saplarin_perencanaan_delegasi_catatan ?: 'Tidak ada instruksi khusus.' }}
                    </div>
                </div>
            </div>

            <div class="alert alert-info mt-4 mb-0 small">
                Halaman pengeditan komponen anggaran akan dihubungkan
                pada tahap implementasi rasionalisasi.
            </div>

        </div>
    </div>

@endsection
