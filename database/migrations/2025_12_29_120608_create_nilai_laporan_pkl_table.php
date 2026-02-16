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
        Schema::create('nilai_laporan_pkl', function (Blueprint $table) {
            $table->id('id_nilai_laporan_pkl');
            $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa')->onDelete('cascade');
            $table->string('deskripsi', 256);
            $table->integer('hasil_nilai');
            $table->boolean('kompeten')->nullable();
            $table->enum('kode_indikator', ['analisis usaha', 'laporan', 'presentasi']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nilai_laporan_pkl');
    }
};
