<?php

namespace Database\Seeders;

use App\Models\Jurusan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class JurusanSeeder extends Seeder
{
    public const DEFAULT_JURUSAN = [
        ['kode_jurusan' => 'RPL', 'nama_jurusan' => 'Rekayasa Perangkat Lunak'],
        ['kode_jurusan' => 'TKJ', 'nama_jurusan' => 'Teknik Komputer Jaringan'],
        ['kode_jurusan' => 'DKV', 'nama_jurusan' => 'Desain Komunikasi Visual'],
        ['kode_jurusan' => 'UIUX', 'nama_jurusan' => 'UI/UX Desain'],
    ];

    public function run(): void
    {
        foreach (self::DEFAULT_JURUSAN as $item) {
            Jurusan::updateOrCreate(
                ['kode_jurusan' => $item['kode_jurusan']],
                ['nama_jurusan' => $item['nama_jurusan']]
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
