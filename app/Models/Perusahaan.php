<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\File;
use App\Models\PengajuanPerusahaan;

class Perusahaan extends Model
{
    protected $table = 'perusahaan'; 
    
    protected $primaryKey = 'id_perusahaan';
    protected $fillable = [
        'id_user',
        'nama_perusahaan',
        'alamat_perusahaan',
        'kota',
        'kode_pos',
        'nomor_telepon',
        'website',
        'email',
        'bidang_usaha',
        'nama_pimpinan_perusahaan',
        'jabatan_pimpinan',
        'latitude',
        'longitude',
        'usulan_latitude',
        'usulan_longitude',
        'usulan_koordinat_status',
        'usulan_koordinat_by_siswa',
        'usulan_koordinat_catatan',
        'koordinat_confirmed_by_guru',
        'koordinat_confirmed_by_dudi',
        'koordinat_confirmed_at',
        'radius_absensi',
        'kuota_maksimal',
        'deskripsi',
        'benefit',
        'keahlian',
        'status_kerjasama',
        'is_active',
    ];

    protected $casts = [
        'benefit' => 'array',
        'keahlian' => 'array',
        'is_active' => 'boolean',
        'koordinat_confirmed_at' => 'datetime',
    ];

    /**
     * Mendapatkan icon perusahaan (polymorphic relation ke tabel files)
     */
    public function icon()
    {
        return $this->morphOne(File::class, 'reference', 'reference_type', 'reference_id', 'id_perusahaan');
    }

    /**
     * Mendapatkan daftar pengajuan prapkl siswa ke perusahaan ini
     */
    public function pengajuan()
    {
        return $this->hasMany(PengajuanPerusahaan::class, 'id_perusahaan', 'id_perusahaan');
    }

    public function pembimbingPerusahaan()
    {
        return $this->hasMany(PembimbingPerusahaan::class, 'id_perusahaan', 'id_perusahaan');
    }

    public function visit()
    {
        return $this->hasMany(Visit::class, 'id_perusahaan', 'id_perusahaan');
    }

    public function pengusulKoordinatSiswa()
    {
        return $this->belongsTo(Siswa::class, 'usulan_koordinat_by_siswa', 'id_siswa');
    }

    public function konfirmasiKoordinatGuru()
    {
        return $this->belongsTo(Guru::class, 'koordinat_confirmed_by_guru', 'id_guru');
    }

    public function konfirmasiKoordinatDudi()
    {
        return $this->belongsTo(PembimbingPerusahaan::class, 'koordinat_confirmed_by_dudi', 'id_pembimbing');
    }
}
