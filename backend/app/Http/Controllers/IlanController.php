<?php

namespace App\Http\Controllers;

use App\Models\Ilan;
use App\Models\IlanFoto;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class IlanController extends Controller
{
    /**
     * Tüm aktif ilanları listele (public)
     * Filtreleme ve sayfalama destekli
     */
    public function index(Request $request): JsonResponse
    {
        $query = Ilan::with(['emlakci:id,ad,soyad,telefon,foto', 'kapakFoto'])
            ->aktif()
            ->filtrele($request->all());

        // Sıralama
        $sirala = $request->get('sirala', 'created_at');
        $yon    = $request->get('yon', 'desc');
        $izinliSiralama = ['created_at', 'fiyat', 'one_cikan'];
        if (in_array($sirala, $izinliSiralama)) {
            $query->orderBy($sirala, $yon === 'asc' ? 'asc' : 'desc');
        }

        $perPage = min((int) $request->get('per_page', 12), 50);
        $ilanlar = $query->paginate($perPage);

        return response()->json([
            'basarili' => true,
            'data'     => $ilanlar->items(),
            'meta'     => [
                'toplam'       => $ilanlar->total(),
                'sayfa'        => $ilanlar->currentPage(),
                'son_sayfa'    => $ilanlar->lastPage(),
                'per_page'     => $ilanlar->perPage(),
                'sonraki'      => $ilanlar->nextPageUrl(),
                'onceki'       => $ilanlar->previousPageUrl(),
            ],
        ]);
    }

    /**
     * Öne çıkan ilanları getir (public)
     */
    public function oneCikanlar(): JsonResponse
    {
        $ilanlar = Ilan::with(['emlakci:id,ad,soyad,telefon,foto', 'kapakFoto'])
            ->aktif()
            ->oneCikan()
            ->latest()
            ->limit(6)
            ->get();

        return response()->json([
            'basarili' => true,
            'data'     => $ilanlar,
        ]);
    }

    /**
     * İlan detayını göster (public)
     */
    public function show(int $id): JsonResponse
    {
        $ilan = Ilan::with(['emlakci:id,ad,soyad,telefon,foto', 'fotolar'])
            ->aktif()
            ->findOrFail($id);

        // Emlakçı foto URL'sini ekle
        if ($ilan->emlakci && $ilan->emlakci->foto) {
            $ilan->emlakci->foto_url = url("storage/emlakci/{$ilan->emlakci->foto}");
        }

        // Fotoğraf URL'lerini ekle
        $ilan->fotolar->each(function ($foto) {
            $foto->url      = url("storage/ilanlar/{$foto->dosya_adi}");
            $foto->thumb_url = url("storage/ilanlar/thumbs/{$foto->dosya_adi}");
        });

        return response()->json([
            'basarili' => true,
            'data'     => $ilan,
        ]);
    }

    /**
     * Emlakçının kendi ilanlarını listele (auth gerekli)
     */
    public function benimIlanlarim(Request $request): JsonResponse
    {
        $emlakci = $request->user();

        $ilanlar = Ilan::with('kapakFoto')
            ->where('emlakci_id', $emlakci->id)
            ->latest()
            ->paginate(20);

        return response()->json([
            'basarili' => true,
            'data'     => $ilanlar->items(),
            'meta'     => [
                'toplam'    => $ilanlar->total(),
                'sayfa'     => $ilanlar->currentPage(),
                'son_sayfa' => $ilanlar->lastPage(),
            ],
        ]);
    }

    /**
     * Yeni ilan oluştur (auth gerekli)
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'baslik'       => 'required|string|max:255',
            'aciklama'     => 'required|string',
            'fiyat'        => 'required|numeric|min:0',
            'tur'          => 'required|in:satilik,kiralik',
            'mulk_tipi'    => 'required|in:daire,villa,arsa,isyeri,mustakil,yazlik',
            'sehir'        => 'required|string|max:100',
            'ilce'         => 'nullable|string|max:100',
            'mahalle'      => 'nullable|string|max:100',
            'adres'        => 'nullable|string',
            'oda_sayisi'   => 'nullable|string|max:20',
            'banyo_sayisi' => 'nullable|integer|min:0|max:20',
            'm2_brut'      => 'nullable|integer|min:0',
            'm2_net'       => 'nullable|integer|min:0',
            'kat'          => 'nullable|integer',
            'bina_kat'     => 'nullable|integer|min:0',
            'bina_yasi'    => 'nullable|integer|min:0',
            'isitma_tipi'  => 'nullable|string|max:100',
            'aidat'        => 'nullable|numeric|min:0',
            'tapu_durumu'  => 'nullable|string|max:100',
            'aktif'        => 'boolean',
            'one_cikan'    => 'boolean',
            'fotolar.*'    => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
        ], [
            'baslik.required'    => 'Başlık zorunludur.',
            'aciklama.required'  => 'Açıklama zorunludur.',
            'fiyat.required'     => 'Fiyat zorunludur.',
            'tur.required'       => 'Tür seçimi zorunludur.',
            'mulk_tipi.required' => 'Mülk tipi seçimi zorunludur.',
            'sehir.required'     => 'Şehir zorunludur.',
            'fotolar.*.image'    => 'Yüklenen dosya fotoğraf olmalıdır.',
            'fotolar.*.max'      => 'Her fotoğraf en fazla 5 MB olabilir.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'basarili' => false,
                'mesaj'    => 'Doğrulama hatası.',
                'hatalar'  => $validator->errors(),
            ], 422);
        }

        $data                = $request->except(['fotolar']);
        $data['emlakci_id']  = $request->user()->id;
        $data['aktif']       = $request->boolean('aktif', true);
        $data['one_cikan']   = $request->boolean('one_cikan', false);

        $ilan = Ilan::create($data);

        // Fotoğrafları yükle
        if ($request->hasFile('fotolar')) {
            $this->fotograflariYukle($ilan, $request->file('fotolar'));
        }

        return response()->json([
            'basarili' => true,
            'mesaj'    => 'İlan başarıyla oluşturuldu.',
            'data'     => $ilan->load('fotolar'),
        ], 201);
    }

    /**
     * İlanı güncelle (auth + sahip kontrolü)
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $ilan = Ilan::where('emlakci_id', $request->user()->id)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'baslik'       => 'sometimes|required|string|max:255',
            'aciklama'     => 'sometimes|required|string',
            'fiyat'        => 'sometimes|required|numeric|min:0',
            'tur'          => 'sometimes|required|in:satilik,kiralik',
            'mulk_tipi'    => 'sometimes|required|in:daire,villa,arsa,isyeri,mustakil,yazlik',
            'sehir'        => 'sometimes|required|string|max:100',
            'ilce'         => 'nullable|string|max:100',
            'mahalle'      => 'nullable|string|max:100',
            'adres'        => 'nullable|string',
            'oda_sayisi'   => 'nullable|string|max:20',
            'banyo_sayisi' => 'nullable|integer|min:0|max:20',
            'm2_brut'      => 'nullable|integer|min:0',
            'm2_net'       => 'nullable|integer|min:0',
            'kat'          => 'nullable|integer',
            'bina_kat'     => 'nullable|integer|min:0',
            'bina_yasi'    => 'nullable|integer|min:0',
            'isitma_tipi'  => 'nullable|string|max:100',
            'aidat'        => 'nullable|numeric|min:0',
            'tapu_durumu'  => 'nullable|string|max:100',
            'aktif'        => 'boolean',
            'one_cikan'    => 'boolean',
            'fotolar.*'    => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'basarili' => false,
                'mesaj'    => 'Doğrulama hatası.',
                'hatalar'  => $validator->errors(),
            ], 422);
        }

        $data = $request->except(['fotolar']);
        $ilan->update($data);

        // Yeni fotoğraflar ekle
        if ($request->hasFile('fotolar')) {
            $mevcutSayisi = $ilan->fotolar()->count();
            $this->fotograflariYukle($ilan, $request->file('fotolar'), $mevcutSayisi);
        }

        return response()->json([
            'basarili' => true,
            'mesaj'    => 'İlan başarıyla güncellendi.',
            'data'     => $ilan->load('fotolar'),
        ]);
    }

    /**
     * İlanı sil (soft delete) (auth + sahip kontrolü)
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $ilan = Ilan::where('emlakci_id', $request->user()->id)->findOrFail($id);
        $ilan->delete();

        return response()->json([
            'basarili' => true,
            'mesaj'    => 'İlan silindi.',
        ]);
    }

    /**
     * İlan durumunu değiştir (aktif/pasif) (auth + sahip kontrolü)
     */
    public function durumDegistir(Request $request, int $id): JsonResponse
    {
        $ilan = Ilan::where('emlakci_id', $request->user()->id)->findOrFail($id);
        $ilan->update(['aktif' => !$ilan->aktif]);

        return response()->json([
            'basarili' => true,
            'mesaj'    => $ilan->aktif ? 'İlan aktif edildi.' : 'İlan pasif edildi.',
            'aktif'    => $ilan->aktif,
        ]);
    }

    /**
     * Panel istatistiklerini döner (auth gerekli)
     */
    public function istatistikler(Request $request): JsonResponse
    {
        $emlakciId = $request->user()->id;

        return response()->json([
            'basarili' => true,
            'data'     => [
                'toplam_ilan'     => Ilan::where('emlakci_id', $emlakciId)->count(),
                'aktif_ilan'      => Ilan::where('emlakci_id', $emlakciId)->where('aktif', true)->count(),
                'pasif_ilan'      => Ilan::where('emlakci_id', $emlakciId)->where('aktif', false)->count(),
                'one_cikan_ilan'  => Ilan::where('emlakci_id', $emlakciId)->where('one_cikan', true)->count(),
                'satilik_ilan'    => Ilan::where('emlakci_id', $emlakciId)->where('tur', 'satilik')->count(),
                'kiralik_ilan'    => Ilan::where('emlakci_id', $emlakciId)->where('tur', 'kiralik')->count(),
                'son_ilanlar'     => Ilan::with('kapakFoto')
                    ->where('emlakci_id', $emlakciId)
                    ->latest()
                    ->limit(5)
                    ->get(),
            ],
        ]);
    }

    /**
     * Fotoğrafları disk'e kaydet ve veritabanına ekle
     */
    private function fotograflariYukle(Ilan $ilan, array $dosyalar, int $baslangicSira = 0): void
    {
        foreach ($dosyalar as $index => $dosya) {
            $uzanti   = $dosya->getClientOriginalExtension();
            $dosyaAdi = time() . '_' . $ilan->id . '_' . ($baslangicSira + $index) . '.' . $uzanti;

            // Orijinal boyut kaydet
            $dosya->storeAs('ilanlar', $dosyaAdi, 'public');

            IlanFoto::create([
                'ilan_id'   => $ilan->id,
                'dosya_adi' => $dosyaAdi,
                'sira'      => $baslangicSira + $index,
            ]);
        }
    }
}
