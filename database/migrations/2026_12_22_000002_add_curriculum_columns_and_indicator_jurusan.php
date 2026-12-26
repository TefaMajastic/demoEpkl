<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Selaraskan tabel jurusan dengan hierarki Kurikulum SMK (Permendikdasmen 12/2025 & Kepmendikbudristek 244/M/2024)
        //    tanpa memecah relasi id_jurusan yang sudah dipakai seluruh modul.
        Schema::table('jurusan', function (Blueprint $table) {
            if (!Schema::hasColumn('jurusan', 'bidang_keahlian')) {
                $table->string('bidang_keahlian', 150)->nullable()->after('nama_jurusan');
            }
            if (!Schema::hasColumn('jurusan', 'program_keahlian')) {
                $table->string('program_keahlian', 150)->nullable()->after('bidang_keahlian');
            }
        });

        // Backfill data resmi untuk RPL & TKJ jika baris sudah ada dan kolom masih kosong.
        $curriculumDefaults = [
            'RPL' => [
                'bidang_keahlian' => 'Teknologi Informasi',
                'program_keahlian' => 'Pengembangan Perangkat Lunak dan Gim',
            ],
            'TKJ' => [
                'bidang_keahlian' => 'Teknologi Informasi',
                'program_keahlian' => 'Teknik Jaringan Komputer dan Telekomunikasi',
            ],
        ];

        foreach ($curriculumDefaults as $kode => $attrs) {
            DB::table('jurusan')
                ->where('kode_jurusan', $kode)
                ->where(function ($query) {
                    $query->whereNull('bidang_keahlian')->orWhereNull('program_keahlian');
                })
                ->update($attrs);
        }

        // 2. Siapkan kolom id_jurusan (nullable) di indikator_penilaian agar mendukung TP baku per jurusan.
        //    NULL = indikator umum lintas jurusan (mis. 6 indikator Sikap/Soft Skills & 9 rubrik Laporan/Presentasi).
        Schema::table('indikator_penilaian', function (Blueprint $table) {
            if (!Schema::hasColumn('indikator_penilaian', 'id_jurusan')) {
                $table->foreignId('id_jurusan')
                    ->nullable()
                    ->after('id_kategori')
                    ->constrained('jurusan', 'id_jurusan')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('indikator_penilaian', 'id_jurusan')) {
            Schema::table('indikator_penilaian', function (Blueprint $table) {
                $table->dropConstrainedForeignId('id_jurusan');
            });
        }

        Schema::table('jurusan', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['bidang_keahlian', 'program_keahlian'],
                fn (string $col) => Schema::hasColumn('jurusan', $col)
            ));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
