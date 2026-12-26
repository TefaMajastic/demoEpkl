<?php

namespace Database\Seeders;

use App\Models\Jurusan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JurusanSeeder extends Seeder
{
    public const DEFAULT_JURUSAN = [
        [
            'kode_jurusan' => 'RPL',
            'nama_jurusan' => 'Rekayasa Perangkat Lunak',
            'bidang_keahlian' => 'Teknologi Informasi',
            'program_keahlian' => 'Pengembangan Perangkat Lunak dan Gim',
        ],
        [
            'kode_jurusan' => 'TKJ',
            'nama_jurusan' => 'Teknik Komputer Jaringan',
            'bidang_keahlian' => 'Teknologi Informasi',
            'program_keahlian' => 'Teknik Jaringan Komputer dan Telekomunikasi',
        ],
        [
            'kode_jurusan' => 'DKV',
            'nama_jurusan' => 'Desain Komunikasi Visual',
            'bidang_keahlian' => null,
            'program_keahlian' => null,
        ],
        [
            'kode_jurusan' => 'UIUX',
            'nama_jurusan' => 'UI/UX Desain',
            'bidang_keahlian' => null,
            'program_keahlian' => null,
        ],
    ];

    public function run(): void
    {
        foreach (self::DEFAULT_JURUSAN as $item) {
            Jurusan::updateOrCreate(
                ['kode_jurusan' => $item['kode_jurusan']],
                [
                    'nama_jurusan' => $item['nama_jurusan'],
                    'bidang_keahlian' => $item['bidang_keahlian'],
                    'program_keahlian' => $item['program_keahlian'],
                ]
            );
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement(
                "SELECT setval(pg_get_serial_sequence('jurusan', 'id_jurusan'), COALESCE((SELECT MAX(id_jurusan) FROM jurusan), 1), true)"
            );
        }
    }

    public static function resolveId(?string $value): int
    {
        $found = Jurusan::resolveByNameOrCode($value);
        if ($found) {
            return $found->id_jurusan;
        }

        $rpl = Jurusan::firstOrCreate(
            ['kode_jurusan' => 'RPL'],
            ['nama_jurusan' => 'Rekayasa Perangkat Lunak']
        );

        return $rpl->id_jurusan;
    }
}
