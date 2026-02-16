//ubah nama file menjadi nilai_keterampilan_baru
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
         Schema::create('nilai_keterampilan_baru', function (Blueprint $table) {
            $table->id('id_nilai_keterampilan_baru');
            $table->foreignId('id_siswa')->constrained('siswa', 'id_siswa')->onDelete('cascade');
            $table->string('deskripsi', 256);
            $table->integer('hasil_nilai');
            $table->boolean('kompeten')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('nilai_ketermapilan_baru');
    }
};
