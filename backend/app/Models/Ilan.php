<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ilan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'ilanlar';

    protected $fillable = [
        'emlakci_id',
        'baslik',
        'aciklama',
        'fiyat',
        'tur',
        'mulk_tipi',
        'sehir',
        'ilce',
        'mahalle',
        'adres',
        'koordinat_lat',
        'koordinat_lng',
        'oda_sayisi',
        'banyo_sayisi',
        'm2_brut',
        'm2_net',
        'kat',
        'bina_kat',
        'bina_yasi',
        'isitma_tipi',
        'aidat',
        'tapu_durumu',
        'aktif',
        'one_cikan',
    ];

    protected $casts = [
        'fiyat'          => 'decimal:2',
        'aktif'          => 'boolean',
        'one_cikan'      => 'boolean',
        'koordinat_lat'  => 'decimal:8',
        'koordinat_lng'  => 'decimal:8',
        'created_at'     => 'datetime',
        'updated_at'     => 'datetime',
        'deleted_at'     => 'datetime',
    ];

    /**
     * İlanın sahibi emlakçı
     */
    public function emlakci()
    {
        return $this->belongsTo(Emlakci::class, 'emlakci_id');
    }

    /**
     * İlana ait fotoğraflar
     */
    public function fotolar()
    {
        return $this->hasMany(IlanFoto::class, 'ilan_id')->orderBy('sira');
    }

    /**
     * İlanın kapak fotoğrafı (ilk fotoğraf)
     */
    public function kapakFoto()
    {
        return $this->hasOne(IlanFoto::class, 'ilan_id')->orderBy('sira')->limit(1);
    }

    /**
     * Fiyatı Türkçe formatlı döner
     */
    public function getFiyatFormatlAttribute(): string
    {
        return number_format($this->fiyat, 0, ',', '.') . ' ₺';
    }

    /**
     * Aktif ilanları filtrele
     */
    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    /**
     * Öne çıkan ilanları filtrele
     */
    public function scopeOneCikan($query)
    {
        return $query->where('one_cikan', true);
    }

    /**
     * Arama filtrelerini uygula
     */
    public function scopeFiltrele($query, array $filtreler)
    {
        if (!empty($filtreler['tur'])) {
            $query->where('tur', $filtreler['tur']);
        }
        if (!empty($filtreler['mulk_tipi'])) {
            $query->where('mulk_tipi', $filtreler['mulk_tipi']);
        }
        if (!empty($filtreler['sehir'])) {
            $query->where('sehir', 'like', '%' . $filtreler['sehir'] . '%');
        }
        if (!empty($filtreler['ilce'])) {
            $query->where('ilce', 'like', '%' . $filtreler['ilce'] . '%');
        }
        if (!empty($filtreler['fiyat_min'])) {
            $query->where('fiyat', '>=', $filtreler['fiyat_min']);
        }
        if (!empty($filtreler['fiyat_max'])) {
            $query->where('fiyat', '<=', $filtreler['fiyat_max']);
        }
        if (!empty($filtreler['m2_min'])) {
            $query->where('m2_net', '>=', $filtreler['m2_min']);
        }
        if (!empty($filtreler['m2_max'])) {
            $query->where('m2_net', '<=', $filtreler['m2_max']);
        }
        if (!empty($filtreler['oda_sayisi'])) {
            $query->where('oda_sayisi', $filtreler['oda_sayisi']);
        }
        if (!empty($filtreler['q'])) {
            $query->where(function ($q) use ($filtreler) {
                $q->where('baslik', 'like', '%' . $filtreler['q'] . '%')
                  ->orWhere('aciklama', 'like', '%' . $filtreler['q'] . '%')
                  ->orWhere('sehir', 'like', '%' . $filtreler['q'] . '%')
                  ->orWhere('ilce', 'like', '%' . $filtreler['q'] . '%');
            });
        }
        return $query;
    }
}
