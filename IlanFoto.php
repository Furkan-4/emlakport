<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class IlanFoto extends Model
{
    use HasFactory;

    protected $table = 'ilan_fotolar';

    protected $fillable = [
        'ilan_id',
        'dosya_adi',
        'sira',
    ];

    protected $casts = [
        'sira'       => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Fotoğrafın ait olduğu ilan
     */
    public function ilan()
    {
        return $this->belongsTo(Ilan::class, 'ilan_id');
    }

    /**
     * Fotoğrafın tam URL'sini döner
     */
    public function getUrlAttribute(): string
    {
        return url("storage/ilanlar/{$this->dosya_adi}");
    }

    /**
     * Küçük (thumbnail) versiyonunun URL'sini döner
     */
    public function getThumbUrlAttribute(): string
    {
        return url("storage/ilanlar/thumbs/{$this->dosya_adi}");
    }
}
