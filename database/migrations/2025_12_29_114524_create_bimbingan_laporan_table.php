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
         Schema::create('bimbingan_laporan', function (Blueprint $table) {
            $table->id('id_bimbingan_laporan');
            $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa')->onDelete('cascade');
// <<<<<<< HEAD:database/migrations/2025_12_29_114524_create_bimbingan_laporan_table.php.php
//              //urutan permasalah ubah ke text data type nya
//             $table->unsignedBigInteger('urutan_permasalahan');
// =======
            $table->text('urutan_permasalahan');
// >>>>>>> a1121f3 (- fix penamaan file dari .php.php menjadi .php):database/migrations/2025_12_29_114524_create_bimbingan_laporan_table.php
            $table->string('paraf_pembimbing_sekolah', 128);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bimbingan_laporan');
    }
};
