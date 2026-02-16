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
         Schema::create('jadwal_pembekalan', function (Blueprint $table) {
            $table->id('id_jadwal_pembekalan');
            $table->string('nama_kegiatan', 50);
            $table->string('nama_pemateri', 50);
            $table->time('jam_awal');
            $table->time('jam_akhir');
            $table->text('tempat');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jadwal_pembekalan');
    }
};
