<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Menyelaraskan kategori & indikator penilaian resmi blangko SMKN 1 Majalengka:
 * - Kategori 1: Aspek Non-Teknis / Sikap (50%)
 * - Kategori 2: Aspek Teknis / Keterampilan (20%)
 * - Kategori 3: Sinkronisasi CP Fase F (0%, dikelola SinkronisasiCpSeeder)
 * - Kategori 4: Keterampilan Baru DUDI (10%)
 * - Kategori 5: Analisis Usaha, Laporan & Presentasi PKL (20% — 9 indikator baku)
 */
class PenilaianMasterSeeder extends Seeder
{
    public const KATEGORI_SIKAP_ID = 1;
    public const KATEGORI_TEKNIS_ID = 2;
    public const KATEGORI_CP_ID = 3;
    public const KATEGORI_KET_BARU_ID = 4;
    public const KATEGORI_LAPORAN_ID = 5;

    /**
     * Urutan 9 indikator Laporan PKL & Presentasi yang dipetakan ke rubric key Edit.vue
     * serta selaras dengan pencocokan keyword pada Siswa\PenilaianController::laporan().
     *
     * @var array<string, array{id: int, label: string}>
     */
    public const LAPORAN_RUBRIC_INDICATORS = [
        'analisisUsaha' => [
            'id' => 9,
            'label' => 'Analisis Usaha Secara Mandiri melalui Pembuatan Laporan dan Presentasi',
        ],
        'bab1' => [
            'id' => 10,
            'label' => 'Bab I Pendahuluan (latar belakang, tujuan)',
        ],
        'bab2' => [
            'id' => 11,
            'label' => 'Bab II Proses Pelaksanaan (waktu, tempat, alat, proses pengerjaan, K3LH, hasil)',
        ],
        'bab3' => [
            'id' => 12,
            'label' => 'Bab III Temuan (keterlaksanaan, manfaat, tindak lanjut, analisis & rencana usaha)',
        ],
        'bab4' => [
            'id' => 13,
            'label' => 'Bab IV Penutup (kesimpulan, saran)',
        ],
        'format' => [
            'id' => 14,
            'label' => 'Format Penulisan Laporan (sistematika, kaidah bahasa EYD, diketik & dijilid rapi)',
        ],
        'penyajian' => [
            'id' => 15,
            'label' => 'Kemampuan Berbicara di Depan Umum (Penyajian, Isi, Logika, Penampilan)',
        ],
        'bahasa' => [
            'id' => 16,
            'label' => 'Penguasaan Materi Presentasi & Tanya Jawab',
        ],
        'tanyaJawab' => [
            'id' => 17,
            'label' => 'Kualitas Media Presentasi (Slide/Visual)',
        ],
    ];

    public function run(): void
    {
        $this->call(SinkronisasiCpSeeder::class);

        $categories = [
            self::KATEGORI_SIKAP_ID => [
                'nama_kategori' => 'Aspek Non-Teknis (Sikap)',
                'bobot' => 50,
                'nilai_minimal' => 75,
            ],
            self::KATEGORI_TEKNIS_ID => [
                'nama_kategori' => 'Aspek Teknis (Keterampilan)',
                'bobot' => 20,
                'nilai_minimal' => 75,
            ],
            self::KATEGORI_KET_BARU_ID => [
                'nama_kategori' => 'Keterampilan Baru (DUDI)',
                'bobot' => 10,
                'nilai_minimal' => 75,
            ],
            self::KATEGORI_LAPORAN_ID => [
                'nama_kategori' => 'Analisis Usaha, Laporan & Presentasi PKL',
                'bobot' => 20,
                'nilai_minimal' => 75,
            ],
        ];

        foreach ($categories as $idKategori => $attrs) {
            DB::table('kategori_penilaian')->updateOrInsert(
                ['id_kategori' => $idKategori],
                $attrs
            );
        }

        $indicators = [
            // 6 indikator baku resmi Sikap / Soft Skills (blangko Daftar Nilai PKL SMKN 1 Majalengka)
            1 => ['id_kategori' => self::KATEGORI_SIKAP_ID, 'nama_indikator' => 'Etika Komunikasi'],
            2 => ['id_kategori' => self::KATEGORI_SIKAP_ID, 'nama_indikator' => 'Integritas'],
            18 => ['id_kategori' => self::KATEGORI_SIKAP_ID, 'nama_indikator' => 'Etos Kerja'],
            19 => ['id_kategori' => self::KATEGORI_SIKAP_ID, 'nama_indikator' => 'Kerja Sama'],
            20 => ['id_kategori' => self::KATEGORI_SIKAP_ID, 'nama_indikator' => 'Kepedulian Sosial dan Lingkungan'],
            21 => ['id_kategori' => self::KATEGORI_SIKAP_ID, 'nama_indikator' => 'Ketaatan Norma, K3LH dan POS'],
            3 => ['id_kategori' => self::KATEGORI_TEKNIS_ID, 'nama_indikator' => 'Kemampuan Koding dan Problem Solving'],
            8 => ['id_kategori' => self::KATEGORI_KET_BARU_ID, 'nama_indikator' => 'Kompetensi Keterampilan Baru Sesuai Kebutuhan DU/DI'],
        ];

        foreach (self::LAPORAN_RUBRIC_INDICATORS as $spec) {
            $indicators[$spec['id']] = [
                'id_kategori' => self::KATEGORI_LAPORAN_ID,
                'nama_indikator' => $spec['label'],
            ];
        }

        foreach ($indicators as $idIndikator => $attrs) {
            DB::table('indikator_penilaian')->updateOrInsert(
                ['id_indikator' => $idIndikator],
                $attrs
            );
        }

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach (['kategori_penilaian' => 'id_kategori', 'indikator_penilaian' => 'id_indikator'] as $table => $pk) {
                DB::statement(
                    "SELECT setval(pg_get_serial_sequence('{$table}', '{$pk}'), COALESCE((SELECT MAX({$pk}) FROM {$table}), 1), (SELECT MAX({$pk}) FROM {$table}) IS NOT NULL)"
                );
            }
        }
    }
}
