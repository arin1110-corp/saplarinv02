<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saplarin_perencanaan_rka_detail', function (Blueprint $table) {
            $table->string('saplarin_perencanaan_rka_detail_kegiatan')
                ->nullable()
                ->after('saplarin_perencanaan_rka_detail_jenis');
        });
    }

    public function down(): void
    {
        Schema::table('saplarin_perencanaan_rka_detail', function (Blueprint $table) {
            $table->dropColumn('saplarin_perencanaan_rka_detail_kegiatan');
        });
    }
};