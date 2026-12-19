<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasFactory;

    // Menegaskan nama tabel
    protected $table = 'roles';

    // Menyesuaikan primary key dengan ERD
    protected $primaryKey = 'id_role';

    // Kolom yang boleh diisi
    protected $fillable = [
        'role_name',
    ];

    /**
     * Relasi balik (Many-to-Many) ke tabel users
     * Ini berguna jika sewaktu-waktu kita ingin mencari: 
     * "Siapa saja user yang memiliki jabatan Kaprodi?"
     */
    public function users()
    {
        return $this->belongsToMany(
            User::class,
            'user_roles',
            'id_role',
            'id_user'
        );
    }
}