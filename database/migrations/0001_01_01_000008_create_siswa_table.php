<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('siswa', function (Blueprint $table) {
            $table->id('id_siswa');
            $table->foreignId('id_user')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->string('nis', 50)->unique();
            $table->string('nama_lengkap', 100);
            $table->string('tempat_lahir_siswa', 100)->nullable();
            $table->date('tanggal_lahir_siswa')->nullable();
            $table->string('agama_siswa', 50)->nullable();
            $table->string('jenis_kelamin', 20)->nullable();
            $table->string('kelas_siswa', 50)->nullable();
            $table->string('jurusan_siswa', 100)->nullable();
            $table->string('nomor_telepon_siswa', 30)->nullable();
            $table->text('alamat_siswa')->nullable();
            $table->string('status', 50)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('siswa'); }
};