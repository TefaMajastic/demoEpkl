<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('pkl', function (Blueprint $table) {
            $table->id('id_pkl');
            $table->foreignId('id_pengajuan')->constrained('pengajuan_perusahaan', 'id_pengajuan')->cascadeOnDelete();
            $table->foreignId('id_guru')->constrained('guru', 'id_guru')->cascadeOnDelete();
            $table->foreignId('id_pembimbing')->constrained('pembimbing_perusahaan', 'id_pembimbing')->cascadeOnDelete();
            $table->string('status', 30)->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('pkl'); }
};