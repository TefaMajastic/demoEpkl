<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JurnalHarian extends Model
{
    protected $table = 'jurnal_harian';
    protected $primaryKey = 'id_jurnal';

    protected $guarded = ['id_jurnal'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date:Y-m-d',
        ];
    }

    public function pkl()
    {
        return $this->belongsTo(Pkl::class, 'id_pkl', 'id_pkl');
    }

    public function files()
    {
        return $this->morphMany(File::class, 'reference', 'reference_type', 'reference_id', 'id_jurnal');
    }
}
