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
        Schema::create('perusahaan', function (Blueprint $table) {
            $table->id('id_perusahaan');
            $table->foreignId('id_user')->constrained('users', 'id_user')->onDelete('cascade');
            $table->string('nama_perusahaan', 128);
            $table->text('alamat_perusahaan');
            $table->string('kode_pos', 11)->nullable();
            $table->string('nomor_telepon', 15)->nullable();
            $table->string('website', 256)->nullable();
            $table->string('email', 128)->nullable();
            $table->string('bidang_usaha', 50);
            $table->string('nama_pimpinan_perusahaan', 50);
            $table->string('nama_pembimbing_perusahaan_1', 50);
            $table->string('nama_pembimbing_perusahaan_2', 50)->nullable();
            $table->date('tanggal_awal_pkl');
            $table->date('tanggal_akhir_pkl');
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('perusahaan');
    }
};
