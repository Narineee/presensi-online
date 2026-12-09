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
        Schema::table('magang', function (Blueprint $table) {
            $table->string('nomor_sertifikat', 100)->nullable()->after('sertifikat_template_id');
            $table->string('kode_verifikasi', 64)->nullable()->unique()->after('nomor_sertifikat');
            $table->enum('status_sertifikat', ['draft', 'disahkan'])->default('draft')->after('kode_verifikasi');
            $table->timestamp('disahkan_at')->nullable()->after('status_sertifikat');
            $table->foreignId('disahkan_oleh')->nullable()->after('disahkan_at')->constrained('pengguna')->nullOnDelete();
            $table->string('penandatangan_nama', 255)->nullable()->after('disahkan_oleh');
            $table->string('penandatangan_nip', 50)->nullable()->after('penandatangan_nama');
            $table->string('penandatangan_jabatan', 150)->nullable()->after('penandatangan_nip');
            $table->string('penandatangan_pangkat', 100)->nullable()->after('penandatangan_jabatan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('magang', function (Blueprint $table) {
            $table->dropForeign(['disahkan_oleh']);
            $table->dropColumn([
                'nomor_sertifikat',
                'kode_verifikasi',
                'status_sertifikat',
                'disahkan_at',
                'disahkan_oleh',
                'penandatangan_nama',
                'penandatangan_nip',
                'penandatangan_jabatan',
                'penandatangan_pangkat',
            ]);
        });
    }
};
