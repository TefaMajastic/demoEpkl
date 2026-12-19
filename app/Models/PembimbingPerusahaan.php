<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembimbingPerusahaan extends Model
{
    protected $table = 'pembimbing_perusahaan';
    protected $primaryKey = 'id_pembimbing';

    public $timestamps = false;

    protected $guarded = ['id_pembimbing'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function perusahaan()
    {
        return $this->belongsTo(Perusahaan::class, 'id_perusahaan', 'id_perusahaan');
    }

    public function pkl()
    {
        return $this->hasMany(Pkl::class, 'id_pembimbing', 'id_pembimbing');
    }
}
