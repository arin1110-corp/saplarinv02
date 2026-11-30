<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | HEADER / DOKUMEN RKA
        |--------------------------------------------------------------------------
        */
        Schema::create('saplarin_perencanaan_rka', function (Blueprint $table) {
            $table->bigIncrements('saplarin_perencanaan_rka_id');

            $table->string('saplarin_perencanaan_rka_uid', 100)->unique();

            // Unit kerja hardcode
            $table->string('saplarin_perencanaan_rka_unit_kerja', 150);

            // Relasi ke master saplarin_sub_kegiatan
            $table->unsignedBigInteger('saplarin_perencanaan_rka_sub_kegiatan_id');

            $table->unsignedSmallInteger('saplarin_perencanaan_rka_tahun_anggaran');

            // RKA Awal, Perubahan I, Perubahan II, dst.
            $table->string('saplarin_perencanaan_rka_versi', 50);

            $table->unsignedSmallInteger('saplarin_perencanaan_rka_urutan_versi')
                ->default(0);

            // File PDF asli
            $table->string('saplarin_perencanaan_rka_nama_file')->nullable();
            $table->string('saplarin_perencanaan_rka_file_path');

            // Metadata hasil ekstraksi PDF
            $table->json('saplarin_perencanaan_rka_metadata')->nullable();

            // Total anggaran hasil ekstraksi
            $table->decimal('saplarin_perencanaan_rka_total_anggaran', 20, 2)
                ->default(0);

            // Status proses import
            $table->string('saplarin_perencanaan_rka_status', 30)
                ->default('draft');

            // Pengguna yang melakukan import
            $table->unsignedBigInteger('saplarin_perencanaan_rka_import_user_id')
                ->nullable();

            $table->string('saplarin_perencanaan_rka_import_user_uid', 100)
                ->nullable();

            $table->timestamp('saplarin_perencanaan_rka_tanggal_import')
                ->nullable();

            $table->timestamps();

            $table->index([
                'saplarin_perencanaan_rka_unit_kerja',
                'saplarin_perencanaan_rka_sub_kegiatan_id',
                'saplarin_perencanaan_rka_tahun_anggaran'
            ], 'idx_perencanaan_rka_identitas');
        });

        /*
        |--------------------------------------------------------------------------
        | RINCIAN REKENING DAN KOMPONEN BELANJA
        |--------------------------------------------------------------------------
        */
        Schema::create('saplarin_perencanaan_rka_rincian', function (Blueprint $table) {
            $table->bigIncrements('saplarin_perencanaan_rka_rincian_id');

            $table->unsignedBigInteger('saplarin_perencanaan_rka_rincian_rka_id');

            // Kode rekening SIPD
            $table->string('saplarin_perencanaan_rka_rincian_kode_rekening', 100)
                ->nullable();

            $table->text('saplarin_perencanaan_rka_rincian_uraian')->nullable();

            // rekening / komponen / kelompok / sumber dana
            $table->string('saplarin_perencanaan_rka_rincian_jenis', 30)
                ->default('rekening');

            $table->text('saplarin_perencanaan_rka_rincian_koefisien')->nullable();

            $table->string('saplarin_perencanaan_rka_rincian_satuan', 100)
                ->nullable();

            $table->decimal('saplarin_perencanaan_rka_rincian_volume', 20, 4)
                ->nullable();

            $table->decimal('saplarin_perencanaan_rka_rincian_harga', 20, 2)
                ->nullable();

            $table->decimal('saplarin_perencanaan_rka_rincian_ppn', 8, 2)
                ->nullable();

            $table->decimal('saplarin_perencanaan_rka_rincian_jumlah', 20, 2)
                ->default(0);

            $table->text('saplarin_perencanaan_rka_rincian_spesifikasi')
                ->nullable();

            $table->unsignedInteger('saplarin_perencanaan_rka_rincian_urutan')
                ->default(0);

            $table->timestamps();

            $table->index(
                'saplarin_perencanaan_rka_rincian_rka_id',
                'idx_perencanaan_rka_rincian_rka'
            );

            $table->index(
                'saplarin_perencanaan_rka_rincian_kode_rekening',
                'idx_perencanaan_rka_kode_rekening'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saplarin_perencanaan_rka_rincian');
        Schema::dropIfExists('saplarin_perencanaan_rka');
    }
};