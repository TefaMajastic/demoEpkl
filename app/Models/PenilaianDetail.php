<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenilaianDetail extends Model
{
    protected $table = 'penilaian_detail';
    protected $primaryKey = 'id_penilaian';

    public $timestamps = false;

    protected $guarded = ['id_penilaian'];

    protected function casts(): array
    {
        return [
            'nilai' => 'integer',
            'tanggal_penilaian' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function pkl()
    {
        return $this->belongsTo(Pkl::class, 'id_pkl', 'id_pkl');
    }

    public function indikator()
    {
        return $this->belongsTo(IndikatorPenilaian::class, 'id_indikator', 'id_indikator');
    }
}
