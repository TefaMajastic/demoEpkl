<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('pembimbing_perusahaan', function (Blueprint $table) {
            $table->id('id_pembimbing');
            $table->foreignId('id_user')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->foreignId('id_perusahaan')->constrained('perusahaan', 'id_perusahaan')->cascadeOnDelete();
            $table->string('nama_pembimbing', 100);
            $table->string('nomor_telepon', 30)->nullable();
            $table->string('jabatan', 100)->nullable();
            $table->timestamp('created_at')->nullable(); // Ditambahkan nullable agar tidak error default
        });
    }
    public function down(): void { Schema::dropIfExists('pembimbing_perusahaan'); }
};