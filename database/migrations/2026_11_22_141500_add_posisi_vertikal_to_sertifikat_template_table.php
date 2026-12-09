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
            $table->string('posisi_vertikal', 20)->default('tengah')->after('tipe_layout');
            $table->smallInteger('margin_atas_mm')->default(0)->after('posisi_vertikal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sertifikat_template', function (Blueprint $table) {
            $table->dropColumn(['posisi_vertikal', 'margin_atas_mm']);
        });
    }
};
