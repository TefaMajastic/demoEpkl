<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $primaryKey = 'id_user';
    protected $fillable = [
        'username',
        'password',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
    public function siswa()
    {
        // hasOne(ModelTujuannya, 'foreign_key_di_sana', 'local_key_di_sini')
        return $this->hasOne(Siswa::class, 'id_user', 'id_user');
    }

    public function guru()
    {
        return $this->hasOne(Guru::class, 'id_user', 'id_user');
    }

    public function pembimbingPerusahaan()
    {
        return $this->hasOne(PembimbingPerusahaan::class, 'id_user', 'id_user');
    }

    /**
     * Relasi Many-to-Many ke tabel roles melalui user_roles
     */
    public function roles()
    {
        return $this->belongsToMany(
            Role::class,   // Model tujuan
            'user_roles',  // Nama tabel pivot
            'id_user',     // Foreign key model ini di tabel pivot
            'id_role'      // Foreign key model tujuan di tabel pivot
        );
    }

    /**
     * Helper untuk mengecek role user
     * Penggunaan: $user->hasRole('siswa')
     */
    public function hasRole(string $roleName)
    {
        return $this->roles()->where('role_name', $roleName)->exists();
    }
}
