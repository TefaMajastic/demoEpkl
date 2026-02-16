<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
        'nama_pembimbing_perusahaan_1',
        'tanggal_awal_pkl',
        'tanggal_akhir_pkl'
    ];
}
