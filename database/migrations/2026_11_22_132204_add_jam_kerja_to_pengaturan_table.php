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
        Schema::table('pengaturan', function (Blueprint $table) {
            $table->time('jam_masuk_mulai')->default('07:30:00')->after('website');
            $table->time('jam_masuk_selesai')->default('08:00:00')->after('jam_masuk_mulai');
            $table->time('jam_pulang_mulai')->default('16:00:00')->after('jam_masuk_selesai');
            $table->time('jam_pulang_selesai')->default('18:30:00')->after('jam_pulang_mulai');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengaturan', function (Blueprint $table) {
            $table->dropColumn([
                'jam_masuk_mulai',
                'jam_masuk_selesai',
                'jam_pulang_mulai',
                'jam_pulang_selesai',
            ]);
        });
    }
};
