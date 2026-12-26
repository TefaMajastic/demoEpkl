<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Guru extends Model
{
    protected $table = 'guru';
    
    protected $primaryKey = 'id_guru';
    protected $fillable = [
        'id_user',
        'nomor_induk_kepegawaian',
        'nama_guru',
        'nomor_telepon',
        'jabatan',
        'id_jurusan',
        'status',
        'alasan_nonaktif',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class, 'id_jurusan', 'id_jurusan');
    }

    public function pkl()
    {
        return $this->hasMany(Pkl::class, 'id_guru', 'id_guru');
    }

    public function visit()
    {
        return $this->hasMany(Visit::class, 'id_guru', 'id_guru');
    }

    public function pengesahanNilaiAkhir()
    {
        return $this->hasMany(NilaiAkhir::class, 'approved_lulus_by_kaprodi', 'id_guru');
    }
}
