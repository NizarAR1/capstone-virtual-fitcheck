<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_coba', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna')->cascadeOnDelete();
            $table->foreignId('pakaian_id')->constrained('pakaian')->cascadeOnDelete();
            $table->string('foto_kamera');
            $table->string('hasil_ai')->nullable();
            $table->string('status')->default('menunggu');
            $table->text('catatan_kecocokan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_coba');
    }
};
