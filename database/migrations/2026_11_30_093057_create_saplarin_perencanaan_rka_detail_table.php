<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('saplarin_perencanaan_rka_detail', function (Blueprint $table) {
            $table->bigIncrements('saplarin_perencanaan_rka_detail_id');

            // Relasi ke RKA Header
            $table->unsignedBigInteger('saplarin_perencanaan_rka_detail_rka_id');

            // Identitas rekening dan uraian
            $table->string('saplarin_perencanaan_rka_detail_kode_rekening', 100)->nullable();
            $table->text('saplarin_perencanaan_rka_detail_uraian')->nullable();

            // Jenis rincian
            $table->string('saplarin_perencanaan_rka_detail_jenis', 50)->nullable();

            // Komponen perhitungan
            $table->decimal('saplarin_perencanaan_rka_detail_koefisien', 20, 4)->default(0);
            $table->string('saplarin_perencanaan_rka_detail_satuan', 100)->nullable();
            $table->decimal('saplarin_perencanaan_rka_detail_volume', 20, 4)->default(0);
            $table->decimal('saplarin_perencanaan_rka_detail_harga', 20, 2)->default(0);

            // Pajak dan jumlah
            $table->decimal('saplarin_perencanaan_rka_detail_ppn', 20, 2)->default(0);
            $table->decimal('saplarin_perencanaan_rka_detail_jumlah', 20, 2)->default(0);

            // Spesifikasi dan urutan
            $table->text('saplarin_perencanaan_rka_detail_spesifikasi')->nullable();
            $table->unsignedInteger('saplarin_perencanaan_rka_detail_urutan')->default(0);

            $table->timestamps();

            $table->index(
                'saplarin_perencanaan_rka_detail_rka_id',
                'idx_rka_detail_rka_id'
            );

            $table->foreign(
                'saplarin_perencanaan_rka_detail_rka_id',
                'fk_rka_detail_header'
            )->references('saplarin_perencanaan_rka_id')
                ->on('saplarin_perencanaan_rka')
                ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('saplarin_perencanaan_rka_detail');
    }
};