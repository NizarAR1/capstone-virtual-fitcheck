<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            if (!Schema::hasColumn('pengguna', 'password')) {
                $table->string('password')->nullable()->after('email');
            }
            if (!Schema::hasColumn('pengguna', 'remember_token')) {
                $table->rememberToken()->after('role');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            if (Schema::hasColumn('pengguna', 'remember_token')) {
                $table->dropRememberToken();
            }
            if (Schema::hasColumn('pengguna', 'password')) {
                $table->dropColumn('password');
            }
        });
    }
};
