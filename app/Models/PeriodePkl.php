<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodePkl extends Model
{
    // Beri tahu Laravel nama tabel aslinya
    protected $table = 'periode_pkl';
    
    // Beri tahu Laravel primary key-nya
    protected $primaryKey = 'id_periode';
    
    // Buka gerbang Mass Assignment kecuali untuk id_periode
    protected $guarded = ['id_periode'];
    
    // Nonaktifkan timestamps karena tabel tidak memiliki created_at dan updated_at
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function praPkl()
    {
        return $this->hasMany(PraPkl::class, 'id_periode', 'id_periode');
    }
}