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
         Schema::create('siswa', function (Blueprint $table) {
            $table->id('id_siswa');
            $table->foreignId('id_user')->constrained('users', 'id_user')->onDelete('cascade');
            $table->foreignId('id_perusahaan')->constrained('perusahaan', 'id_perusahaan')->onDelete('cascade');
            $table->foreignId('id_guru')->constrained('guru', 'id_guru')->onDelete('cascade');
            $table->string('nama_lengkap', 50);
            $table->string('nomor_identitas_siswa', 15)->unique();
            $table->string('tempat_lahir_siswa', 50);
            $table->date('tanggal_lahir_siswa');
            $table->string('agama_siswa', 50);
            $table->string('kelas_siswa', 50);
            $table->enum('jurusan_siswa', ['DPIB', 'TITL', 'TPM', 'TKR', 'TSM', 'RPL', 'TKJ']);
            $table->string('nomor_telepon_siswa', 16)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('siswa');
    }
};
