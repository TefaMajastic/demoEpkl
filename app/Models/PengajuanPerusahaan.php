<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\File;

class PengajuanPerusahaan extends Model
{
    protected $table = 'pengajuan_perusahaan';
    protected $primaryKey = 'id_pengajuan';
    protected $fillable = [
        'id_prapkl',
        'id_perusahaan',
        'approved_by_kaprodi',
        'status_approval',
        'status_penempatan_admin',
        'catatan',
        'tanggal_pengajuan',
        'tanggal_respon'
    ];

    public function dokumenSyarat()
    {
        return $this->morphMany(File::class, 'reference', 'reference_type', 'reference_id', 'id_pengajuan');
    }

    public function prapkl()
    {
        return $this->belongsTo(PraPkl::class, 'id_prapkl', 'id_prapkl');
    }

    public function perusahaan()
    {
        return $this->belongsTo(Perusahaan::class, 'id_perusahaan', 'id_perusahaan');
    }

    public function pkl()
    {
        return $this->hasOne(Pkl::class, 'id_pengajuan', 'id_pengajuan');
    }
}
