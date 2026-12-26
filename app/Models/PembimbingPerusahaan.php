<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembimbingPerusahaan extends Model
{
    protected $table = 'pembimbing_perusahaan';
    protected $primaryKey = 'id_pembimbing';

    public $timestamps = false;

    protected $guarded = ['id_pembimbing'];

    protected $hidden = [
        'access_token_hash',
        'pin_hash',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'access_token_expires_at' => 'datetime',
            'last_accessed_at' => 'datetime',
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

    public function signatureFile()
    {
        return $this->morphOne(File::class, 'reference', 'reference_type', 'reference_id', 'id_pembimbing')
            ->latestOfMany('id_file');
    }

    public function hasActiveMagicLink(): bool
    {
        return ! empty($this->access_token_hash)
            && ($this->access_token_expires_at === null || $this->access_token_expires_at->isFuture());
    }

    public function hasPin(): bool
    {
        return ! empty($this->pin_hash);
    }
}
