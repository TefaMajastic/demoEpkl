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
         Schema::create('guru', function (Blueprint $table) {
            $table->id('id_guru');
            $table->foreignId('id_user')->constrained('users', 'id_user')->onDelete('cascade');
            $table->string('nama_guru', 50);
            $table->enum('jenis_kelamin', ['L', 'P']);
            $table->bigInteger('nomor_induk_kepegawaian');
            $table->enum('jurusan', ['DPIB', 'TITL', 'TPM', 'TKR', 'TSM', 'RPL', 'TKJ']);
            $table->boolean('kaprodi')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guru');
    }
};
