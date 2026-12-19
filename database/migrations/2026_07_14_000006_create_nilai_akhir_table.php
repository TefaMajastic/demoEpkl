<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('nilai_akhir', function (Blueprint $table) {
            $table->id('id_nilaiakhir');
            $table->foreignId('id_pkl')->constrained('pkl', 'id_pkl')->cascadeOnDelete();
            $table->foreignId('approved_lulus_by_kaprodi')->constrained('guru', 'id_guru')->cascadeOnDelete();
            $table->integer('total_nilai')->nullable();
            $table->string('status_laporan', 30)->nullable();
            $table->string('kelulusan', 30)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    public function down(): void { Schema::dropIfExists('nilai_akhir'); }
};