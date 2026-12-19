<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absensi extends Model
{
    protected $table = 'absensi';
    protected $primaryKey = 'id_absensi';

    public $timestamps = false;

    protected $guarded = ['id_absensi'];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'latitude_datang' => 'float',
            'longitude_datang' => 'float',
            'latitude_pulang' => 'float',
            'longitude_pulang' => 'float',
        ];
    }

    public function pkl()
    {
        return $this->belongsTo(Pkl::class, 'id_pkl', 'id_pkl');
    }

    public function files()
    {
        return $this->morphMany(File::class, 'reference');
    }
}
