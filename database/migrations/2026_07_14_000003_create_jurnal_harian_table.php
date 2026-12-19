<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('jurnal_harian', function (Blueprint $table) {
            $table->id('id_jurnal');
            $table->foreignId('id_pkl')->constrained('pkl', 'id_pkl')->cascadeOnDelete();
            $table->date('tanggal')->nullable();
            $table->text('kegiatan')->nullable();
            $table->string('status', 30)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('jurnal_harian'); }
};