@extends('ModulPerencanaan.layouts.app')

@section('content')
    <div class="container-fluid py-4">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold mb-1">Import RKA PDF</h4>
                <p class="text-muted mb-0">
                    Unggah dokumen RKA SIPD untuk diproses dan diperiksa.
                </p>
            </div>

            <a href="{{ route('perencanaan.rka.index') }}" class="btn btn-outline-secondary">
                Kembali
            </a>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger">
                <strong>Import gagal!</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">

                <form action="{{ route('perencanaan.rka.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Unit Kerja</label>
                            <select name="unit_kerja" class="form-select" required>
                                <option value="">Pilih Unit Kerja</option>
                                @foreach ($unitKerja as $unit)
                                    <option value="{{ $unit }}" @selected(old('unit_kerja') == $unit)>
                                        {{ $unit }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Sub Kegiatan</label>
                            <select name="sub_kegiatan_id" class="form-select" required>
                                <option value="">Pilih Sub Kegiatan</option>
                                @foreach ($subKegiatan as $item)
                                    <option value="{{ $item->sub_kegiatan_id }}" @selected(old('sub_kegiatan_id') == $item->sub_kegiatan_id)>
                                        {{ $item->sub_kegiatan_kode }} -
                                        {{ $item->sub_kegiatan_nama }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Tahun Anggaran</label>
                            <input type="number" name="tahun_anggaran" class="form-control" min="2020" max="2100"
                                value="{{ old('tahun_anggaran', date('Y')) }}" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Versi RKA</label>
                            <select name="versi" id="versi" class="form-select" required>
                                <option value="RKA Awal" data-urutan="0">RKA Awal</option>
                                <option value="Perubahan I" data-urutan="1">Perubahan I</option>
                                <option value="Perubahan II" data-urutan="2">Perubahan II</option>
                                <option value="Perubahan III" data-urutan="3">Perubahan III</option>
                                <option value="Perubahan IV" data-urutan="4">Perubahan IV</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Urutan Versi</label>
                            <input type="number" name="urutan_versi" id="urutan_versi" class="form-control" min="0"
                                max="99" value="{{ old('urutan_versi', 0) }}" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-semibold">File RKA PDF</label>
                            <input type="file" name="file_rka" class="form-control" accept=".pdf,application/pdf"
                                required>
                            <small class="text-muted">
                                PDF maksimal 20 MB. PDF hasil scan belum didukung.
                            </small>
                        </div>

                    </div>

                    <div class="alert alert-info mt-4">
                        <i class="bi bi-info-circle me-1"></i>
                        File PDF asli akan disimpan sebagai arsip. Hasil ekstraksi
                        disimpan sebagai draft dan perlu diperiksa sebelum digunakan.
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-cloud-upload me-1"></i>
                            Import RKA
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const versi = document.getElementById('versi');
            const urutan = document.getElementById('urutan_versi');

            versi.addEventListener('change', function() {
                urutan.value = versi.options[versi.selectedIndex].dataset.urutan;
            });
        });
    </script>
@endsection
