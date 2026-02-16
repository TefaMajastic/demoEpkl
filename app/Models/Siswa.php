<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Siswa extends Model
{
    protected $table = 'siswa';
    
    protected $primaryKey = 'id_siswa';
    protected $fillable = [
        'id_user',
        'id_perusahaan',
        'id_guru',
        'nama_lengkap',
        'nomor_identitas_siswa',
        'tempat_lahir_siswa',
        'tanggal_lahir_siswa',
        'agama_siswa',
        'kelas_siswa',
        'jurusan_siswa',
        'nomor_telepon_siswa'
    ];
}
