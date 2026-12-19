<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('guru', function (Blueprint $table) {
            $table->id('id_guru');
            $table->foreignId('id_user')->constrained('users', 'id_user')->cascadeOnDelete();
            $table->string('nomor_induk_kepegawaian', 100)->nullable();
            $table->string('nama_guru', 100);
            $table->string('nomor_telepon', 30)->nullable();
            $table->string('jabatan', 100)->nullable();
            $table->string('status', 50)->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('guru'); }
};