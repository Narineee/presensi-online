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
        Schema::table('sertifikat_template', function (Blueprint $table) {
            $table->string('nama_penandatangan', 255)->nullable()->after('margin_atas_mm');
            $table->string('nip_penandatangan', 50)->nullable()->after('nama_penandatangan');
            $table->string('jabatan_penandatangan', 150)->nullable()->after('nip_penandatangan');
            $table->string('pangkat_penandatangan', 100)->nullable()->after('jabatan_penandatangan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sertifikat_template', function (Blueprint $table) {
            $table->dropColumn([
                'nama_penandatangan',
                'nip_penandatangan',
                'jabatan_penandatangan',
                'pangkat_penandatangan',
            ]);
        });
    }
};
