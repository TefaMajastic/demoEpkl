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
        Schema::create('files', function (Blueprint $table) {
            $table->id('id_file');
            
            // Otomatis membuat 'reference_type' (varchar) dan 'reference_id' (bigint)
            $table->morphs('reference'); 
            
            // Siapa yang mengupload file ini?
            $table->foreignId('uploaded_by')->nullable()->constrained('users', 'id_user')->nullOnDelete();
            
            $table->string('ori_name', 255); // Nama asli file dari HP siswa
            $table->string('stored_name', 255); // Nama unik acak agar tidak bentrok
            $table->text('path'); // Lokasi folder
            $table->string('mime_type', 100)->nullable(); // contoh: image/jpeg, application/pdf
            $table->bigInteger('size')->default(0); // Ukuran dalam bytes
            $table->string('storage_disk', 100)->default('public'); // 'public', nanti ke contoh -> 's3'
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('files');
    }
};
