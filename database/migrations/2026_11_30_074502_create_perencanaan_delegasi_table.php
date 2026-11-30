<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saplarin_perencanaan_delegasi', function (Blueprint $table) {
            $table->bigIncrements('saplarin_perencanaan_delegasi_id');

            $table->unsignedBigInteger('saplarin_perencanaan_delegasi_user_id');

            $table->string('saplarin_perencanaan_delegasi_sub_kegiatan_uid', 100);
            $table->string('saplarin_perencanaan_delegasi_nama_sub_kegiatan');

            $table->unsignedBigInteger('saplarin_perencanaan_delegasi_delegated_by');

            $table->text('saplarin_perencanaan_delegasi_catatan')->nullable();

            $table->date('saplarin_perencanaan_delegasi_tanggal_mulai')->nullable();
            $table->date('saplarin_perencanaan_delegasi_tanggal_selesai')->nullable();

            $table->enum('saplarin_perencanaan_delegasi_status', [
                'aktif',
                'selesai',
                'dicabut',
            ])->default('aktif');

            $table->timestamps();

            $table->index(
                [
                    'saplarin_perencanaan_delegasi_user_id',
                    'saplarin_perencanaan_delegasi_sub_kegiatan_uid',
                ],
                'idx_perencanaan_delegasi_user_sub'
            );

            $table->index(
                'saplarin_perencanaan_delegasi_status',
                'idx_perencanaan_delegasi_status'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saplarin_perencanaan_delegasi');
    }
};