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
     * Mencocokkan kode atau nama jurusan (mis. 'RPL' / 'Rekayasa Perangkat Lunak') ke record tabel jurusan.
     */
    public static function resolveByNameOrCode(?string $input): ?self
    {
        $raw = trim((string) $input);
        if ($raw === '') {
            return null;
        }

        $normalized = strtolower($raw);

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
            if ($normalized === $needle || str_contains($normalized, $needle)) {
                $found = self::where('kode_jurusan', $kode)->first();
                if ($found) {
                    return $found;
                }
            }
        }

        return self::whereRaw('LOWER(kode_jurusan) = ?', [$normalized])
            ->orWhereRaw('LOWER(nama_jurusan) = ?', [$normalized])
            ->first();
    }
}
