<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('jurusan')) {
            Schema::create('jurusan', function (Blueprint $table) {
                $table->id('id_jurusan');
                $table->string('kode_jurusan', 20)->unique();
                $table->string('nama_jurusan', 100)->unique();
                $table->timestamps();
            });
        }

        $now = now();
        $defaults = [
            ['kode_jurusan' => 'RPL', 'nama_jurusan' => 'Rekayasa Perangkat Lunak'],
            ['kode_jurusan' => 'TKJ', 'nama_jurusan' => 'Teknik Komputer Jaringan'],
            ['kode_jurusan' => 'DKV', 'nama_jurusan' => 'Desain Komunikasi Visual'],
            ['kode_jurusan' => 'UIUX', 'nama_jurusan' => 'UI/UX Desain'],
        ];

        foreach ($defaults as $item) {
            if (!DB::table('jurusan')->where('kode_jurusan', $item['kode_jurusan'])->exists()) {
                DB::table('jurusan')->insert([
                    'kode_jurusan' => $item['kode_jurusan'],
                    'nama_jurusan' => $item['nama_jurusan'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (!Schema::hasColumn('guru', 'id_jurusan')) {
            Schema::table('guru', function (Blueprint $table) {
                $table->foreignId('id_jurusan')
                    ->nullable()
                    ->after('jabatan')
                    ->constrained('jurusan', 'id_jurusan')
                    ->nullOnDelete();
            });
        }

        if (!Schema::hasColumn('siswa', 'id_jurusan')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->foreignId('id_jurusan')
                    ->nullable()
                    ->after('kelas_siswa')
                    ->constrained('jurusan', 'id_jurusan')
                    ->nullOnDelete();
            });
        }

        $jurusanByCode = DB::table('jurusan')->pluck('id_jurusan', 'kode_jurusan')->all();
        $defaultRplId = $jurusanByCode['RPL'] ?? null;

        // Migrasi data string siswa.jurusan_siswa ke siswa.id_jurusan sebelum kolom lama dihapus.
        if (Schema::hasColumn('siswa', 'jurusan_siswa')) {
            $siswaRows = DB::table('siswa')->select(['id_siswa', 'jurusan_siswa', 'kelas_siswa'])->get();

            foreach ($siswaRows as $row) {
                $resolvedId = $this->resolveJurusanId($row->jurusan_siswa, $row->kelas_siswa, $now);
                if ($resolvedId !== null) {
                    DB::table('siswa')
                        ->where('id_siswa', $row->id_siswa)
                        ->update(['id_jurusan' => $resolvedId]);
                }
            }

            Schema::table('siswa', function (Blueprint $table) {
                $table->dropColumn('jurusan_siswa');
            });
        }

        // Backfill guru.id_jurusan untuk data guru/kaprodi existing yang belum memiliki jurusan.
        if ($defaultRplId !== null) {
            $guruRows = DB::table('guru')->whereNull('id_jurusan')->get();
            foreach ($guruRows as $guruRow) {
                $label = strtolower(trim((string) ($guruRow->nama_guru . ' ' . $guruRow->jabatan)));
                $matchedId = $defaultRplId;

                if (str_contains($label, 'tkj')) {
                    $matchedId = $jurusanByCode['TKJ'] ?? $defaultRplId;
                } elseif (str_contains($label, 'dkv')) {
                    $matchedId = $jurusanByCode['DKV'] ?? $defaultRplId;
                } elseif (str_contains($label, 'ui/ux') || str_contains($label, 'uiux')) {
                    $matchedId = $jurusanByCode['UIUX'] ?? $defaultRplId;
                }

                DB::table('guru')
                    ->where('id_guru', $guruRow->id_guru)
                    ->update(['id_jurusan' => $matchedId]);
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('siswa', 'jurusan_siswa')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->string('jurusan_siswa', 100)->nullable()->after('kelas_siswa');
            });

            if (Schema::hasTable('jurusan') && Schema::hasColumn('siswa', 'id_jurusan')) {
                $jurusanNames = DB::table('jurusan')->pluck('nama_jurusan', 'id_jurusan')->all();
                foreach (DB::table('siswa')->select(['id_siswa', 'id_jurusan'])->get() as $row) {
                    if ($row->id_jurusan && isset($jurusanNames[$row->id_jurusan])) {
                        DB::table('siswa')
                            ->where('id_siswa', $row->id_siswa)
                            ->update(['jurusan_siswa' => $jurusanNames[$row->id_jurusan]]);
                    }
                }
            }
        }

        if (Schema::hasColumn('siswa', 'id_jurusan')) {
            Schema::table('siswa', function (Blueprint $table) {
                $table->dropConstrainedForeignId('id_jurusan');
            });
        }

        if (Schema::hasColumn('guru', 'id_jurusan')) {
            Schema::table('guru', function (Blueprint $table) {
                $table->dropConstrainedForeignId('id_jurusan');
            });
        }

        Schema::dropIfExists('jurusan');
    }

    private function resolveJurusanId(?string $rawJurusan, ?string $rawKelas, mixed $now): ?int
    {
        $text = strtolower(trim((string) ($rawJurusan ?: $rawKelas)));
        if ($text === '') {
            return null;
        }

        $code = null;
        if (str_contains($text, 'rpl') || str_contains($text, 'rekayasa perangkat lunak')) {
            $code = 'RPL';
        } elseif (str_contains($text, 'tkj') || str_contains($text, 'teknik komputer')) {
            $code = 'TKJ';
        } elseif (str_contains($text, 'dkv') || str_contains($text, 'desain komunikasi visual')) {
            $code = 'DKV';
        } elseif (str_contains($text, 'ui/ux') || str_contains($text, 'uiux')) {
            $code = 'UIUX';
        }

        if ($code !== null) {
            return DB::table('jurusan')->where('kode_jurusan', $code)->value('id_jurusan');
        }

        $cleanName = trim((string) $rawJurusan);
        if ($cleanName === '') {
            return null;
        }

        $existing = DB::table('jurusan')
            ->whereRaw('LOWER(nama_jurusan) = ?', [strtolower($cleanName)])
            ->orWhereRaw('LOWER(kode_jurusan) = ?', [strtolower($cleanName)])
            ->value('id_jurusan');

        if ($existing !== null) {
            return (int) $existing;
        }

        $generatedCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $cleanName) ?: 'JUR', 0, 12));
        $suffix = 1;
        $baseCode = $generatedCode;
        while (DB::table('jurusan')->where('kode_jurusan', $generatedCode)->exists()) {
            $generatedCode = substr($baseCode, 0, 10) . $suffix++;
        }

        return (int) DB::table('jurusan')->insertGetId([
            'kode_jurusan' => $generatedCode,
            'nama_jurusan' => $cleanName,
            'created_at' => $now,
            'updated_at' => $now,
        ], 'id_jurusan');
    }
};
