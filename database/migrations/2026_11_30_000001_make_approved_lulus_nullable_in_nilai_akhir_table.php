<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('nilai_akhir', function (Blueprint $table) {
            $table->unsignedBigInteger('approved_lulus_by_kaprodi')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('nilai_akhir', function (Blueprint $table) {
            $table->unsignedBigInteger('approved_lulus_by_kaprodi')->nullable(false)->change();
        });
    }
};
