<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('absensi', function (Blueprint $table) {
            $table->id('id_absensi');
            $table->foreignId('id_pkl')->constrained('pkl', 'id_pkl')->cascadeOnDelete();
            $table->date('tanggal')->nullable();
            $table->time('jam_datang')->nullable();
            $table->time('jam_pulang')->nullable();
            $table->decimal('latitude_datang', 10, 8)->nullable();
            $table->decimal('longitude_datang', 11, 8)->nullable();
            $table->decimal('latitude_pulang', 10, 8)->nullable();
            $table->decimal('longitude_pulang', 11, 8)->nullable();
            $table->string('status', 30)->nullable();
            $table->text('keterangan')->nullable();
            $table->string('status_approval_izin_sakit', 30)->nullable();
        });
    }
    public function down(): void { Schema::dropIfExists('absensi'); }
};