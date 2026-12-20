<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'username';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'username',
        'name',
        'email',
        'password',
        'peran',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public const ROLES = [
        'Ketua' => 'Ketua Koperasi',
        'Admin' => 'Pengurus',
    ];

    public function isKetua(): bool
    {
        return $this->peran === 'Ketua';
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->peran] ?? $this->peran;
    }

    /** Prefix nama route sesuai peran: "ketua" atau "pengurus". */
    public function routePrefix(): string
    {
        return $this->isKetua() ? 'ketua' : 'pengurus';
    }

    // Relationships
    public function anggotaCreated(): HasMany
    {
        return $this->hasMany(Anggota::class, 'created_by', 'username');
    }

    public function simpananCreated(): HasMany
    {
        return $this->hasMany(Simpanan::class, 'created_by', 'username');
    }

    public function pinjamanCreated(): HasMany
    {
        return $this->hasMany(Pinjaman::class, 'created_by', 'username');
    }

    public function pinjamanApproved(): HasMany
    {
        return $this->hasMany(Pinjaman::class, 'approved_by', 'username');
    }

    public function angsuranCreated(): HasMany
    {
        return $this->hasMany(Angsuran::class, 'created_by', 'username');
    }

    public function jurnalCreated(): HasMany
    {
        return $this->hasMany(JurnalUmum::class, 'created_by', 'username');
    }
}
