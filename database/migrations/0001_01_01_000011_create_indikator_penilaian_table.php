<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('indikator_penilaian', function (Blueprint $table) {
            $table->id('id_indikator');
            $table->foreignId('id_kategori')->constrained('kategori_penilaian', 'id_kategori')->cascadeOnDelete();
            $table->string('nama_indikator', 150);
        });
    }
    public function down(): void { Schema::dropIfExists('indikator_penilaian'); }
};