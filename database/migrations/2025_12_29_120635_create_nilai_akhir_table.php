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
    Schema::create('nilai_akhir_pkl', function (Blueprint $table) {
        $table->id('id_nilai_akhir_pkl');
        
        $table->foreignId('id_siswa')
            ->constrained('siswa', 'id_siswa')
            ->onDelete('cascade');
        
        $table->foreignId('id_nilai_soft_skill')
            ->constrained('nilai_soft_skill', 'id_nilai_soft_skill')
            ->onDelete('cascade');
        
        $table->foreignId('id_nilai_keterampilan')
            ->constrained('nilai_keterampilan', 'id_nilai_keterampilan')
            ->onDelete('cascade');
        
        $table->foreignId('id_nilai_keterampilan_baru')
            ->constrained('nilai_keterampilan_baru', 'id_nilai_keterampilan_baru')
            ->onDelete('cascade');
        
        $table->foreignId('id_nilai_laporan_pkl')
            ->constrained('nilai_laporan_pkl', 'id_nilai_laporan_pkl')
            ->onDelete('cascade');
        
        $table->integer('kalkulasi_nilai');
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nilai_akhir_pkl');
    }
};
