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
        Schema::create('sertifikat_template', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun')->unique();
            $table->string('nama_periode', 100);
            $table->string('background_path')->nullable();
            $table->enum('tipe_layout', ['penuh', 'kartu'])->default('penuh');
            $table->string('nomor_surat_format', 150)->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        Schema::table('magang', function (Blueprint $table) {
            $table->foreignId('sertifikat_template_id')
                ->nullable()
                ->after('status')
                ->constrained('sertifikat_template')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('magang', function (Blueprint $table) {
            $table->dropForeign(['sertifikat_template_id']);
            $table->dropColumn('sertifikat_template_id');
        });

        Schema::dropIfExists('sertifikat_template');
    }
};
