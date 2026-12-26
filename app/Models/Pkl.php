<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pkl extends Model
{
    public const DEFAULT_WORK_DAYS = [1, 2, 3, 4, 5];

    public const DAY_LABELS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    protected $table = 'pkl';
    protected $primaryKey = 'id_pkl';

    protected $guarded = ['id_pkl'];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'hari_kerja' => 'array',
            'jadwal_kerja_set_at' => 'datetime',
        ];
    }

    // --- RELASI UTAMA ---

    public function pengajuanPerusahaan()
    {
        return $this->belongsTo(PengajuanPerusahaan::class, 'id_pengajuan', 'id_pengajuan');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'id_guru', 'id_guru');
    }

    public function pembimbingPerusahaan()
    {
        return $this->belongsTo(PembimbingPerusahaan::class, 'id_pembimbing', 'id_pembimbing');
    }

    // --- RELASI OPERASIONAL MAGANG ---

    public function absensi()
    {
        return $this->hasMany(Absensi::class, 'id_pkl', 'id_pkl');
    }

    public function jurnalHarian()
    {
        return $this->hasMany(JurnalHarian::class, 'id_pkl', 'id_pkl');
    }

    public function penilaianDetail()
    {
        return $this->hasMany(PenilaianDetail::class, 'id_pkl', 'id_pkl');
    }

    public function nilaiAkhir()
    {
        return $this->hasOne(NilaiAkhir::class, 'id_pkl', 'id_pkl');
    }

    /**
     * PKL yang masih membutuhkan pendampingan guru (belum disahkan Lulus oleh Kaprodi setelah selesai,
     * dan tidak berstatus gugur/dibatalkan). Selaras dengan visibilitas Portal Guru.
     */
    public function scopeNeedsSupervision(Builder $query): Builder
    {
        return $query
            ->where(fn (Builder $q) => $q->whereNull('status')->orWhereNotIn(DB::raw('LOWER(status)'), ['gugur', 'dibatalkan']))
            ->where(function (Builder $q) {
                $q->where(fn (Builder $st) => $st->whereNull('status')->orWhereRaw('LOWER(status) != ?', ['selesai']))
                    ->orWhereDoesntHave('nilaiAkhir', function (Builder $na) {
                        $na->whereNotNull('approved_lulus_by_kaprodi')
                            ->whereRaw('LOWER(kelulusan) = ?', ['lulus']);
                    });
            });
    }

    // --- ACCESSOR PRAKTIS UNTUK SISWA & PERUSAHAAN ---

    public function getSiswaAttribute()
    {
        return $this->pengajuanPerusahaan?->prapkl?->siswa;
    }

    public function getPerusahaanAttribute()
    {
        return $this->pengajuanPerusahaan?->perusahaan;
    }

    /**
     * Mengembalikan daftar hari kerja aktif ISO (1=Senin..7=Minggu); fallback ke Senin-Jumat.
     *
     * @return array<int, int>
     */
    public function getEffectiveWorkDays(): array
    {
        $raw = is_array($this->hari_kerja) ? $this->hari_kerja : [];
        $clean = array_values(array_unique(array_filter(
            array_map('intval', $raw),
            static fn (int $d): bool => $d >= 1 && $d <= 7
        )));
        sort($clean);

        return $clean !== [] ? $clean : self::DEFAULT_WORK_DAYS;
    }

    public function hasConfiguredWorkSchedule(): bool
    {
        return $this->jadwal_kerja_set_at !== null;
    }

    public function isWorkDay(int $isoDayOfWeek): bool
    {
        return in_array($isoDayOfWeek, $this->getEffectiveWorkDays(), true);
    }

    public function formatWorkDaysLabel(): string
    {
        $days = $this->getEffectiveWorkDays();
        if ($days === [1, 2, 3, 4, 5]) {
            return 'Senin–Jumat';
        }
        if ($days === [1, 2, 3, 4, 5, 6]) {
            return 'Senin–Sabtu';
        }
        if ($days === [1, 2, 3, 4, 5, 6, 7]) {
            return 'Setiap Hari (Senin–Minggu)';
        }

        return implode(', ', array_map(
            static fn (int $d): string => self::DAY_LABELS[$d] ?? (string) $d,
            $days
        ));
    }
}
