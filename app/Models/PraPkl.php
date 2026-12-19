<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PraPkl extends Model
{
    // Wajib: Menentukan nama tabel yang sesuai dengan database kita
    protected $table = 'prapkl';
    
    // Wajib: Menentukan Primary Key yang kita gunakan
    protected $primaryKey = 'id_prapkl';
    
    // Wajib: Membuka pintu agar kita bisa mengisi data secara massal
    protected $guarded = ['id_prapkl'];

    // Relasi ke tabel Siswa
    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'id_siswa', 'id_siswa');
    }

    // Relasi ke tabel Periode
    public function periode()
    {
        return $this->belongsTo(PeriodePkl::class, 'id_periode', 'id_periode');
    }

    public function dokumenSyarat()
    {
        return $this->morphMany(File::class, 'reference');
    }

    public function pengajuanPerusahaan()
    {
        return $this->hasMany(PengajuanPerusahaan::class, 'id_prapkl', 'id_prapkl');
    }
}