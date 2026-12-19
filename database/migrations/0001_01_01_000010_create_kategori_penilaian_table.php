<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('kategori_penilaian', function (Blueprint $table) {
            $table->id('id_kategori');
            $table->string('nama_kategori', 100);
            $table->integer('bobot');
            $table->integer('nilai_minimal');
        });
    }
    public function down(): void { Schema::dropIfExists('kategori_penilaian'); }
};