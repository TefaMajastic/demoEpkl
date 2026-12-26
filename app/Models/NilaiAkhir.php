<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NilaiAkhir extends Model
{
    protected $table = 'nilai_akhir';
    protected $primaryKey = 'id_nilaiakhir';

    public $timestamps = false;

    protected $guarded = ['id_nilaiakhir'];

    protected function casts(): array
    {
        return [
            'total_nilai' => 'integer',
            'total_jam_pkl' => 'integer',
            'tanggal_sertifikat' => 'date',
            'updated_at' => 'datetime',
        ];
    }

    public function pkl()
    {
        return $this->belongsTo(Pkl::class, 'id_pkl', 'id_pkl');
    }

    public function kaprodi()
    {
        return $this->belongsTo(Guru::class, 'approved_lulus_by_kaprodi', 'id_guru');
    }

    public function files()
    {
        return $this->morphMany(File::class, 'reference', 'reference_type', 'reference_id', 'id_nilaiakhir');
    }
}
