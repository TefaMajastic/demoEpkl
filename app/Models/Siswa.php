<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Siswa extends Model
{
    protected $table = 'siswa';
    protected $primaryKey = 'id_siswa';
    
    // Ini adalah kunci utamanya: Blokir id_siswa saja, sisanya izinkan masuk!
    protected $guarded = ['id_siswa'];

    protected function casts(): array
    {
        return [
            'tanggal_lahir_siswa' => 'date',
        ];
    }

    // --- RELASI ---

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class, 'id_jurusan', 'id_jurusan');
    }

    public function periode()
    {
        return $this->belongsTo(PeriodePkl::class, 'id_periode', 'id_periode');
    }

    public function praPkl()
    {
        return $this->hasOne(PraPkl::class, 'id_siswa', 'id_siswa');
    }
    public function files()
    {
        // 'reference' merujuk pada nama prefix kolom reference_type dan reference_id di tabel files
        return $this->morphMany(File::class, 'reference');
    }

    /**
     * Mendapatkan record PKL aktif milik siswa
     */
    public function getActivePklAttribute()
    {
        return Pkl::whereHas('pengajuanPerusahaan.prapkl', function ($query) {
            $query->where('id_siswa', $this->id_siswa);
        })->latest('id_pkl')->first();
    }
}