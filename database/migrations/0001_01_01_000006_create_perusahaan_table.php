<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('perusahaan', function (Blueprint $table) {
            $table->id('id_perusahaan');
            $table->string('nama_perusahaan', 150);
            $table->text('alamat_perusahaan')->nullable();
            $table->string('kode_pos', 20)->nullable();
            $table->string('nomor_telepon', 30)->nullable();
            $table->string('website', 150)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('bidang_usaha', 100)->nullable();
            $table->string('nama_pimpinan_perusahaan', 100)->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->integer('radius_absensi')->nullable();
            
            // --- Kolom Baru Tambahan ---
            $table->integer('kuota_maksimal')->nullable();
            $table->text('deskripsi')->nullable();
            $table->json('benefit')->nullable();
            $table->json('keahlian')->nullable();
            // ---------------------------

            $table->string('status_kerjasama', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void { 
        Schema::dropIfExists('perusahaan'); 
    }
};