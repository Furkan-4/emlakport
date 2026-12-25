<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Emlakci extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $table = 'emlakciler';

    protected $fillable = [
        'ad',
        'soyad',
        'email',
        'password',
        'telefon',
        'foto',
        'aktif',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'aktif'      => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Emlakçıya ait ilanlar
     */
    public function ilanlar()
    {
        return $this->hasMany(Ilan::class, 'emlakci_id');
    }

    /**
     * Tam adını döner
     */
    public function tamAdAttribute(): string
    {
        return "{$this->ad} {$this->soyad}";
    }

    /**
     * Foto URL'sini döner
     */
    public function getFotoUrlAttribute(): ?string
    {
        if ($this->foto) {
            return url("storage/emlakci/{$this->foto}");
        }
        return null;
    }
}
