<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pakaian', function (Blueprint $table) {
            if (!Schema::hasColumn('pakaian', 'jenis_item')) {
                $table->string('jenis_item', 30)->default('upper_body')->after('nama_baju');
            }
        });

        Schema::table('sesi_coba', function (Blueprint $table) {
            if (!Schema::hasColumn('sesi_coba', 'daftar_item')) {
                $table->json('daftar_item')->nullable()->after('pakaian_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pakaian', function (Blueprint $table) {
            if (Schema::hasColumn('pakaian', 'jenis_item')) {
                $table->dropColumn('jenis_item');
            }
        });

        Schema::table('sesi_coba', function (Blueprint $table) {
            if (Schema::hasColumn('sesi_coba', 'daftar_item')) {
                $table->dropColumn('daftar_item');
            }
        });
    }
};
