<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pakaian_kategori', function (Blueprint $table) {
            $table->foreignId('pakaian_id')->constrained('pakaian')->cascadeOnDelete();
            $table->foreignId('kategori_id')->constrained('kategori')->cascadeOnDelete();
            $table->primary(['pakaian_id', 'kategori_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pakaian_kategori');
    }
};
