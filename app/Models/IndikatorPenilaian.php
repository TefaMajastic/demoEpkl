<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndikatorPenilaian extends Model
{
    protected $table = 'indikator_penilaian';
    protected $primaryKey = 'id_indikator';

    public $timestamps = false;

    protected $guarded = ['id_indikator'];

    public function kategori()
    {
        return $this->belongsTo(KategoriPenilaian::class, 'id_kategori', 'id_kategori');
    }

    public function jurusan()
    {
        return $this->belongsTo(Jurusan::class, 'id_jurusan', 'id_jurusan');
    }

    public function penilaianDetail()
    {
        return $this->hasMany(PenilaianDetail::class, 'id_indikator', 'id_indikator');
    }
}
