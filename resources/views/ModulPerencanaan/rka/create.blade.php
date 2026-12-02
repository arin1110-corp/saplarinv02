
@extends('ModulPerencanaan.layouts.app')

@section('content')

<style>
    .rka-page {
        color: #24344d;
    }

    .rka-card {
        background: #fff;
        border: 1px solid #e7edf5;
        border-radius: 14px;
        box-shadow: 0 4px 15px rgba(15, 42, 77, .04);
        overflow: hidden;
    }

    .rka-card-header {
        padding: 20px 24px;
        border-bottom: 1px solid #e9eef5;
    }

    .rka-card-body {
        padding: 24px;
    }

    .rka-label {
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        margin-bottom: 8px;
    }

    .rka-control {
        min-height: 45px;
        border: 1px solid #dce5f0;
        border-radius: 9px;
        font-size: 13px;
    }

    .rka-control:focus {
        border-color: #1677e8;
        box-shadow: 0 0 0 3px rgba(22, 119, 232, .1);
    }

    .rka-upload {
        border: 2px dashed #cbd9e9;
        background: #f8fbff;
        border-radius: 12px;
        padding: 30px 20px;
        text-align: center;
        transition: .2s;
    }

    .rka-upload:hover {
        border-color: #1677e8;
        background: #f2f8ff;
    }

    .rka-upload-icon {
        width: 60px;
        height: 60px;
        margin: 0 auto 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eaf3ff;
        color: #1677e8;
        border-radius: 15px;
        font-size: 28px;
    }

    .rka-info {
        background: #f2f7ff;
        border: 1px solid #dceaff;
        border-radius: 10px;
        padding: 15px;
        font-size: 12px;
        color: #45617f;
    }

    .rka-btn {
        min-height: 43px;
        border-radius: 9px;
        font-size: 13px;
        font-weight: 600;
        padding: 10px 20px;
    }

    .rka-file-name {
        font-size: 12px;
        font-weight: 600;
        color: #1677e8;
        overflow-wrap: anywhere;
    }

    @media(max-width: 768px) {
        .rka-card-body {
            padding: 17px;
        }

        .rka-card-header {
            padding: 17px;
        }
    }
</style>

<div class="container-fluid py-4 rka-page">

    {{-- HEADER --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Import RKA</h4>
            <div class="text-muted small">
                Impor dokumen Rencana Kerja dan Anggaran ke SAPLARIN
            </div>
        </div>

        <a href="{{ route('perencanaan.rka.index') }}"
            class="btn btn-outline-secondary btn-sm px-3">
            <i class="bi bi-arrow-left me-1"></i>
            Kembali
        </a>
    </div>

    {{-- ERROR --}}
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show">
            <div class="fw-bold mb-1">
                <i class="bi bi-exclamation-circle me-1"></i>
                Import RKA gagal
            </div>

            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

            <button type="button" class="btn-close"
                data-bs-dismiss="alert"></button>
        </div>
    @endif

    {{-- SUCCESS --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close"
                data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row justify-content-center">
        <div class="col-xl-9 col-lg-10">

            <div class="rka-card">

                <div class="rka-card-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rka-upload-icon mb-0"
                            style="width:45px;height:45px;font-size:21px;">
                            <i class="bi bi-file-earmark-spreadsheet"></i>
                        </div>

                        <div>
                            <h6 class="fw-bold mb-1">
                                Informasi Dokumen RKA
                            </h6>
                            <small class="text-muted">
                                Lengkapi informasi dan pilih file RKA.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="rka-card-body">

                    <form action="{{ route('perencanaan.rka.store') }}"
                        method="POST"
                        enctype="multipart/form-data"
                        id="formImportRKA">

                        @csrf

                        <div class="row g-3">

                            {{-- UNIT KERJA --}}
                            <div class="col-md-6">
                                <label class="rka-label">
                                    Unit Kerja
                                    <span class="text-danger">*</span>
                                </label>

                                <select name="unit_kerja"
                                    class="form-select rka-control"
                                    required>

                                    <option value="">Pilih Unit Kerja</option>

                                    @foreach ($unitKerja as $unit)
                                        <option value="{{ $unit }}"
                                            {{ old('unit_kerja') == $unit ? 'selected' : '' }}>
                                            {{ $unit }}
                                        </option>
                                    @endforeach

                                </select>
                            </div>

                            {{-- TAHUN --}}
                            <div class="col-md-6">
                                <label class="rka-label">
                                    Tahun Anggaran
                                    <span class="text-danger">*</span>
                                </label>

                                <input type="number"
                                    name="tahun_anggaran"
                                    class="form-control rka-control"
                                    min="2020"
                                    max="2100"
                                    value="{{ old('tahun_anggaran', date('Y')) }}"
                                    required>
                            </div>

                            {{-- SUB KEGIATAN --}}
                            <div class="col-12">
                                <label class="rka-label">
                                    Sub Kegiatan
                                    <span class="text-danger">*</span>
                                </label>

                                <select name="sub_kegiatan_id"
                                    class="form-select rka-control"
                                    required>

                                    <option value="">Pilih Sub Kegiatan</option>

                                    @foreach ($subKegiatan as $item)
                                        <option value="{{ $item->sub_kegiatan_id }}"
                                            {{ old('sub_kegiatan_id') == $item->sub_kegiatan_id ? 'selected' : '' }}>

                                            {{ $item->sub_kegiatan_kode }}
                                            -
                                            {{ $item->sub_kegiatan_nama }}

                                        </option>
                                    @endforeach

                                </select>
                            </div>

                            {{-- VERSI --}}
                            <div class="col-md-6">
                                <label class="rka-label">
                                    Versi RKA
                                    <span class="text-danger">*</span>
                                </label>

                                <input type="text"
                                    name="versi"
                                    class="form-control rka-control"
                                    placeholder="Contoh: RKA Murni"
                                    value="{{ old('versi') }}"
                                    required>
                            </div>

                            {{-- URUTAN VERSI --}}
                            <div class="col-md-6">
                                <label class="rka-label">
                                    Urutan Versi
                                    <span class="text-danger">*</span>
                                </label>

                                <input type="number"
                                    name="urutan_versi"
                                    class="form-control rka-control"
                                    min="1"
                                    value="{{ old('urutan_versi', 1) }}"
                                    required>
                            </div>

                            {{-- FILE --}}
                            <div class="col-12">

                                <label class="rka-label">
                                    File Dokumen RKA
                                    <span class="text-danger">*</span>
                                </label>

                                <div class="rka-upload">

                                    <div class="rka-upload-icon">
                                        <i class="bi bi-cloud-arrow-up"></i>
                                    </div>

                                    <h6 class="fw-bold mb-1">
                                        Pilih File RKA
                                    </h6>

                                    <p class="text-muted small mb-3">
                                        Unggah dokumen PDF atau Excel hasil ekspor SIPD.
                                    </p>

                                    <input type="file"
                                        name="file_rka"
                                        id="file_rka"
                                        class="form-control rka-control"
                                        accept=".pdf,.xlsx,.xls"
                                        required>

                                    <div class="mt-3">
                                        <div class="rka-file-name"
                                            id="fileName">
                                            Belum ada file dipilih
                                        </div>
                                    </div>

                                    <small class="text-muted d-block mt-2">
                                        Format: PDF, XLS, XLSX · Maksimal 20 MB
                                    </small>

                                </div>
                            </div>

                        </div>

                        {{-- INFORMASI PARSING --}}
                        <div class="rka-info mt-4">

                            <div class="fw-bold mb-2">
                                <i class="bi bi-info-circle me-1"></i>
                                Informasi Pemrosesan
                            </div>

                            <ul class="mb-0 ps-3">
                                <li>
                                    File Excel akan diproses langsung berdasarkan
                                    kolom rincian belanja.
                                </li>
                                <li>
                                    File PDF tetap menggunakan parser PDF SAPLARIN.
                                </li>
                                <li>
                                    Sistem akan membaca rekening, kegiatan SIPD,
                                    komponen, volume, satuan, harga, PPN,
                                    jumlah, dan spesifikasi.
                                </li>
                                <li>
                                    File asli akan disimpan ke ArinDrive.
                                </li>
                            </ul>

                        </div>

                        {{-- ACTION --}}
                        <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">

                            <a href="{{ route('perencanaan.rka.index') }}"
                                class="btn btn-light border rka-btn">
                                Batal
                            </a>

                            <button type="submit"
                                class="btn btn-primary rka-btn"
                                id="btnImport">

                                <i class="bi bi-cloud-upload me-1"></i>
                                Import RKA

                            </button>

                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('file_rka');
        const fileName = document.getElementById('fileName');
        const form = document.getElementById('formImportRKA');
        const button = document.getElementById('btnImport');

        input.addEventListener('change', function () {
            const file = this.files[0];

            if (!file) {
                fileName.textContent = 'Belum ada file dipilih';
                return;
            }

            fileName.textContent = file.name;
        });

        form.addEventListener('submit', function () {
            button.disabled = true;
            button.innerHTML =
                '<span class="spinner-border spinner-border-sm me-2"></span>Memproses RKA...';
        });
    });
</script>

@endsection
