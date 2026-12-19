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
        'bidang_usaha',
        'nama_pimpinan_perusahaan',
        'latitude',
        'longitude',
        'radius_absensi',
        'kuota_maksimal',
        'deskripsi',
        'benefit',
        'keahlian',
        'status_kerjasama',
        'is_active'
    ];

    protected $casts = [
        'benefit' => 'array',
        'keahlian' => 'array',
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
}
