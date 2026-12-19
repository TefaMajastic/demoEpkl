<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        // Nama tabel dipaksa menjadi 'prapkl' sesuai DBML
        Schema::create('prapkl', function (Blueprint $table) {
            $table->id('id_prapkl');
            $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa')->cascadeOnDelete();
            $table->foreignId('id_periode')->constrained('periode_pkl', 'id_periode')->cascadeOnDelete();
            $table->foreignId('approved_by_kaprodi')->nullable()->constrained('guru', 'id_guru')->cascadeOnDelete();
            $table->string('status_approval', 30)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('prapkl'); }
};