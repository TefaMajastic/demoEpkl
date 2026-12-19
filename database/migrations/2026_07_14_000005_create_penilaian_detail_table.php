<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('penilaian_detail', function (Blueprint $table) {
            $table->id('id_penilaian');
            $table->foreignId('id_pkl')->constrained('pkl', 'id_pkl')->cascadeOnDelete();
            $table->foreignId('id_indikator')->constrained('indikator_penilaian', 'id_indikator')->cascadeOnDelete();
            $table->integer('nilai')->nullable();
            $table->text('catatan')->nullable();
            $table->date('tanggal_penilaian')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }
    public function down(): void { Schema::dropIfExists('penilaian_detail'); }
};