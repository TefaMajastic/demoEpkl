<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jurusan extends Model
{
    protected $table = 'jurusan';

    protected $primaryKey = 'id_jurusan';

    protected $fillable = [
        'kode_jurusan',
        'nama_jurusan',
        'bidang_keahlian',
        'program_keahlian',
    ];

    public function guru(): HasMany
    {
        return $this->hasMany(Guru::class, 'id_jurusan', 'id_jurusan');
    }

    public function siswa(): HasMany
    {
        return $this->hasMany(Siswa::class, 'id_jurusan', 'id_jurusan');
    }

    public function indikatorPenilaian(): HasMany
    {
        return $this->hasMany(IndikatorPenilaian::class, 'id_jurusan', 'id_jurusan');
    }

    /**
     * Mencocokkan kode atau nama jurusan (mis. 'RPL', 'XII RPL 1', 'Rekayasa Perangkat Lunak')
     * secara dinamis terhadap seluruh record tabel jurusan lalu fallback ke alias kurikulum.
     */
    public static function resolveByNameOrCode(?string $input): ?self
    {
        $raw = trim((string) $input);
        if ($raw === '') {
            return null;
        }

        $normalized = mb_strtolower($raw);

        $exact = self::whereRaw('LOWER(kode_jurusan) = ?', [$normalized])
            ->orWhereRaw('LOWER(nama_jurusan) = ?', [$normalized])
            ->first();
        if ($exact) {
            return $exact;
        }

        // Cocokkan dinamis terhadap seluruh jurusan di DB (urut dari kode terpanjang agar menghindari benturan substring).
        $allJurusan = self::query()->get(['id_jurusan', 'kode_jurusan', 'nama_jurusan', 'bidang_keahlian', 'program_keahlian'])
            ->sortByDesc(fn (self $j) => mb_strlen((string) $j->kode_jurusan))
            ->values();

        foreach ($allJurusan as $jurusan) {
            $kodePattern = preg_quote((string) $jurusan->kode_jurusan, '/');
            if ($kodePattern !== '' && preg_match('/(?:^|[^a-z0-9])' . $kodePattern . '(?:$|[^a-z0-9])/i', $raw) === 1) {
                return $jurusan;
            }
        }

        foreach ($allJurusan as $jurusan) {
            $nama = mb_strtolower(trim((string) $jurusan->nama_jurusan));
            if ($nama !== '' && str_contains($normalized, $nama)) {
                return $jurusan;
            }
        }

        $aliasMap = [
            'rpl' => 'RPL',
            'kk rpl' => 'RPL',
            'rekayasa perangkat lunak' => 'RPL',
            'tkj' => 'TKJ',
            'teknik komputer jaringan' => 'TKJ',
            'teknik komputer dan jaringan' => 'TKJ',
            'dkv' => 'DKV',
            'desain komunikasi visual' => 'DKV',
            'ui/ux' => 'UIUX',
            'ui/ux desain' => 'UIUX',
            'uiux' => 'UIUX',
        ];

        foreach ($aliasMap as $needle => $kode) {
            $needlePattern = preg_quote($needle, '/');
            if ($normalized === $needle || preg_match('/(?:^|[^a-z0-9])' . $needlePattern . '(?:$|[^a-z0-9])/i', $normalized) === 1) {
                $found = $allJurusan->first(fn (self $j) => strcasecmp((string) $j->kode_jurusan, $kode) === 0);
                if ($found) {
                    return $found;
                }
            }
        }

        return null;
    }
}
