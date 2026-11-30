<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saplarin_perencanaan_rka', function (Blueprint $table) {
            $table->unsignedBigInteger('saplarin_perencanaan_rka_verifikator_id')
                ->nullable()
                ->after('saplarin_perencanaan_rka_status');

            $table->string('saplarin_perencanaan_rka_verifikator_uid', 100)
                ->nullable()
                ->after('saplarin_perencanaan_rka_verifikator_id');

            $table->dateTime('saplarin_perencanaan_rka_tanggal_verifikasi')
                ->nullable()
                ->after('saplarin_perencanaan_rka_verifikator_uid');

            $table->text('saplarin_perencanaan_rka_catatan_verifikasi')
                ->nullable()
                ->after('saplarin_perencanaan_rka_tanggal_verifikasi');
        });
    }

    public function down(): void
    {
        Schema::table('saplarin_perencanaan_rka', function (Blueprint $table) {
            $table->dropColumn([
                'saplarin_perencanaan_rka_verifikator_id',
                'saplarin_perencanaan_rka_verifikator_uid',
                'saplarin_perencanaan_rka_tanggal_verifikasi',
                'saplarin_perencanaan_rka_catatan_verifikasi',
            ]);
        });
    }
};