<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('riwayat_kepala_dinas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kepala_dinas', 150);
            $table->string('nip_kepala_dinas', 50)->nullable();
            $table->string('jabatan_kepala_dinas', 150);
            $table->string('pangkat_golongan', 100)->nullable();
            $table->timestamp('mulai_menjabat_at')->nullable();
            $table->timestamp('selesai_menjabat_at')->nullable();
            $table->boolean('is_aktif')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_kepala_dinas');
    }
};
