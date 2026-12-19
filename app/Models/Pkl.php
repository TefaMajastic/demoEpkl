<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pkl extends Model
{
    protected $table = 'pkl';
    protected $primaryKey = 'id_pkl';

    protected $guarded = ['id_pkl'];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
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

    // --- ACCESSOR PRAKTIS UNTUK SISWA & PERUSAHAAN ---

    public function getSiswaAttribute()
    {
        return $this->pengajuanPerusahaan?->prapkl?->siswa;
    }

    public function getPerusahaanAttribute()
    {
        return $this->pengajuanPerusahaan?->perusahaan;
    }
}
