<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Nama tabel dipaksa menjadi 'pengajuan_perusahaan' sesuai DBML
        Schema::create('pengajuan_perusahaan', function (Blueprint $table) {
            $table->id('id_pengajuan');
            $table->foreignId('id_prapkl')->constrained('prapkl', 'id_prapkl')->cascadeOnDelete();
            $table->foreignId('id_perusahaan')->constrained('perusahaan', 'id_perusahaan')->cascadeOnDelete();
            $table->foreignId('approved_by_kaprodi')->nullable()->constrained('guru', 'id_guru')->cascadeOnDelete();
            $table->string('status_approval', 30)->nullable();
            $table->text('catatan')->nullable();
            $table->date('tanggal_pengajuan')->nullable();
            $table->date('tanggal_respon')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('pengajuan_perusahaan'); }
};