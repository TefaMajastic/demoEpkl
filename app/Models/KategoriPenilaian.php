<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriPenilaian extends Model
{
    protected $table = 'kategori_penilaian';
    protected $primaryKey = 'id_kategori';

    public $timestamps = false;

    protected $guarded = ['id_kategori'];

    protected function casts(): array
    {
        return [
            'bobot' => 'integer',
            'nilai_minimal' => 'integer',
        ];
    }

    public function indikatorPenilaian()
    {
        return $this->hasMany(IndikatorPenilaian::class, 'id_kategori', 'id_kategori');
    }
}
