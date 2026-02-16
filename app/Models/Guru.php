<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Guru extends Model
{
    protected $table = 'guru';
    
    protected $primaryKey = 'id_guru';
    protected $fillable = [
        'id_user',
        'nama_guru',
        'jenis_kelamin',
        'nomor_induk_kepegawaian',
        'jurusan',
        'kaprodi'
    ];
}
