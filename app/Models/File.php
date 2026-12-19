<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    protected $table = 'files';
    protected $primaryKey = 'id_file';
    
    // Buka proteksi kecuali untuk id
    protected $guarded = ['id_file'];

    // --- RELASI POLYMORPHIC ---
    
    /**
     * Relasi ke model apapun yang memiliki file ini (Siswa, PraPkl, dll)
     */
    public function reference()
    {
        return $this->morphTo();
    }

    /**
     * Relasi untuk mengetahui user akun mana yang mengunggah
     */
    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by', 'id_user');
    }
}