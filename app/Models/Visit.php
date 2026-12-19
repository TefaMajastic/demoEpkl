<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    protected $table = 'visit';
    protected $primaryKey = 'id_visit';

    public $timestamps = false;

    protected $guarded = ['id_visit'];

    protected function casts(): array
    {
        return [
            'tanggal_visit' => 'date',
            'created_at' => 'datetime',
        ];
    }

    public function perusahaan()
    {
        return $this->belongsTo(Perusahaan::class, 'id_perusahaan', 'id_perusahaan');
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class, 'id_guru', 'id_guru');
    }
}
