<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPengalihanPembimbing extends Model
{
    protected $table = 'riwayat_pengalihan_pembimbing';

    protected $primaryKey = 'id_pengalihan';

    public $timestamps = false;

    protected $fillable = [
        'id_pkl',
        'id_guru_lama',
        'id_guru_baru',
        'id_admin',
        'alasan',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function pkl(): BelongsTo
    {
        return $this->belongsTo(Pkl::class, 'id_pkl', 'id_pkl');
    }

    public function guruLama(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'id_guru_lama', 'id_guru');
    }

    public function guruBaru(): BelongsTo
    {
        return $this->belongsTo(Guru::class, 'id_guru_baru', 'id_guru');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_admin', 'id_user');
    }
}
