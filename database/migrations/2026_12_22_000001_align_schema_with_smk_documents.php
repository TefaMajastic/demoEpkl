<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Longgarkan pkl.id_pembimbing agar bisa kosong sebelum Admin menetapkan pembimbing DUDI,
        //    dan ganti cascadeOnDelete menjadi nullOnDelete agar riwayat PKL/absensi/jurnal/nilai aman.
        Schema::table('pkl', function (Blueprint $table) {
            $table->dropForeign(['id_pembimbing']);
        });

        Schema::table('pkl', function (Blueprint $table) {
            $table->unsignedBigInteger('id_pembimbing')->nullable()->change();
        });

        Schema::table('pkl', function (Blueprint $table) {
            $table->foreign('id_pembimbing')
                ->references('id_pembimbing')
                ->on('pembimbing_perusahaan')
                ->nullOnDelete();
        });

        // 2. Kolom tambahan perusahaan sesuai dokumen sekolah & Sertifikat PKL (tanpa lat/long dulu).
        Schema::table('perusahaan', function (Blueprint $table) {
            if (!Schema::hasColumn('perusahaan', 'kota')) {
                $table->string('kota', 100)->nullable()->after('alamat_perusahaan');
            }
            if (!Schema::hasColumn('perusahaan', 'jabatan_pimpinan')) {
                $table->string('jabatan_pimpinan', 100)->nullable()->after('nama_pimpinan_perusahaan');
            }
        });

        // 3. Kolom metadata Sertifikat PKL pada nilai_akhir (nomor, tanggal, total jam PKL).
        Schema::table('nilai_akhir', function (Blueprint $table) {
            if (!Schema::hasColumn('nilai_akhir', 'nomor_sertifikat')) {
                $table->string('nomor_sertifikat', 100)->nullable()->after('catatan');
            }
            if (!Schema::hasColumn('nilai_akhir', 'tanggal_sertifikat')) {
                $table->date('tanggal_sertifikat')->nullable()->after('nomor_sertifikat');
            }
            if (!Schema::hasColumn('nilai_akhir', 'total_jam_pkl')) {
                $table->integer('total_jam_pkl')->nullable()->after('tanggal_sertifikat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('nilai_akhir', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['nomor_sertifikat', 'tanggal_sertifikat', 'total_jam_pkl'],
                fn (string $col) => Schema::hasColumn('nilai_akhir', $col)
            ));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('perusahaan', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['kota', 'jabatan_pimpinan'],
                fn (string $col) => Schema::hasColumn('perusahaan', $col)
            ));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('pkl', function (Blueprint $table) {
            $table->dropForeign(['id_pembimbing']);
        });

        $hasNullPembimbing = DB::table('pkl')->whereNull('id_pembimbing')->exists();
        if (!$hasNullPembimbing) {
            Schema::table('pkl', function (Blueprint $table) {
                $table->unsignedBigInteger('id_pembimbing')->nullable(false)->change();
            });
        }

        Schema::table('pkl', function (Blueprint $table) {
            $table->foreign('id_pembimbing')
                ->references('id_pembimbing')
                ->on('pembimbing_perusahaan')
                ->cascadeOnDelete();
        });
    }
};
