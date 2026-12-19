<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Menambahkan kategori non-bobot dan 4 indikator Capaian Pembelajaran (CP) Fase F
 * untuk modul Sinkronisasi CP Siswa (UC-NIL-01) tanpa mengubah struktur tabel.
 */
class SinkronisasiCpSeeder extends Seeder
{
    public const KATEGORI_ID = 3;

    public const INDICATORS = [
        4 => 'CP 1: Etika Komunikasi, Integritas, Etos Kerja, K3LH, dan POS',
        5 => 'CP 2: Kompetensi Teknis Pekerjaan Sesuai POS di Dunia Kerja',
        6 => 'CP 3: Kompetensi Teknis Baru Sesuai Konsentrasi Keahlian',
        7 => 'CP 4: Analisis Usaha Secara Mandiri',
    ];

    public function run(): void
    {
        DB::table('kategori_penilaian')->updateOrInsert(
            ['id_kategori' => self::KATEGORI_ID],
            [
                'nama_kategori' => 'Sinkronisasi CP (Fase F)',
                'bobot' => 0,
                'nilai_minimal' => 0,
            ]
        );

        foreach (self::INDICATORS as $idIndikator => $namaIndikator) {
            DB::table('indikator_penilaian')->updateOrInsert(
                ['id_indikator' => $idIndikator],
                [
                    'id_kategori' => self::KATEGORI_ID,
                    'nama_indikator' => $namaIndikator,
                ]
            );
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            $tables = [
                'kategori_penilaian' => 'id_kategori',
                'indikator_penilaian' => 'id_indikator',
            ];

            foreach ($tables as $table => $pk) {
                DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', '{$pk}'), COALESCE((SELECT MAX({$pk}) FROM {$table}), 1))");
            }
        }
    }
}
