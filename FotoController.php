<?php

namespace App\Http\Controllers;

use App\Models\Ilan;
use App\Models\IlanFoto;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class FotoController extends Controller
{
    /**
     * İlana fotoğraf ekle (auth + sahip kontrolü)
     */
    public function store(Request $request, int $ilanId): JsonResponse
    {
        $ilan = Ilan::where('emlakci_id', $request->user()->id)->findOrFail($ilanId);

        $validator = Validator::make($request->all(), [
            'fotolar'   => 'required|array|min:1|max:20',
            'fotolar.*' => 'required|image|mimes:jpeg,jpg,png,webp|max:5120',
        ], [
            'fotolar.required'  => 'En az bir fotoğraf seçiniz.',
            'fotolar.*.image'   => 'Yüklenen dosya bir fotoğraf olmalıdır.',
            'fotolar.*.mimes'   => 'Fotoğraf formatı jpeg, jpg, png veya webp olmalıdır.',
            'fotolar.*.max'     => 'Her fotoğraf en fazla 5 MB olabilir.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'basarili' => false,
                'mesaj'    => 'Doğrulama hatası.',
                'hatalar'  => $validator->errors(),
            ], 422);
        }

        $mevcutSira   = $ilan->fotolar()->max('sira') ?? -1;
        $yuklenenler  = [];

        foreach ($request->file('fotolar') as $index => $dosya) {
            $uzanti   = $dosya->getClientOriginalExtension();
            $dosyaAdi = time() . '_' . $ilanId . '_' . ($mevcutSira + 1 + $index) . '.' . $uzanti;

            $dosya->storeAs('ilanlar', $dosyaAdi, 'public');

            $foto = IlanFoto::create([
                'ilan_id'   => $ilanId,
                'dosya_adi' => $dosyaAdi,
                'sira'      => $mevcutSira + 1 + $index,
            ]);

            $foto->url       = url("storage/ilanlar/{$dosyaAdi}");
            $foto->thumb_url = url("storage/ilanlar/thumbs/{$dosyaAdi}");
            $yuklenenler[]   = $foto;
        }

        return response()->json([
            'basarili'   => true,
            'mesaj'      => count($yuklenenler) . ' fotoğraf yüklendi.',
            'fotolar'    => $yuklenenler,
        ], 201);
    }

    /**
     * Fotoğrafı sil (auth + sahip kontrolü)
     */
    public function destroy(Request $request, int $fotoId): JsonResponse
    {
        $foto = IlanFoto::with('ilan')->findOrFail($fotoId);

        // Sahiplik kontrolü
        if ($foto->ilan->emlakci_id !== $request->user()->id) {
            return response()->json([
                'basarili' => false,
                'mesaj'    => 'Bu fotoğrafı silme yetkiniz yok.',
            ], 403);
        }

        // Dosyayı diskten sil
        Storage::disk('public')->delete("ilanlar/{$foto->dosya_adi}");
        Storage::disk('public')->delete("ilanlar/thumbs/{$foto->dosya_adi}");

        $foto->delete();

        return response()->json([
            'basarili' => true,
            'mesaj'    => 'Fotoğraf silindi.',
        ]);
    }

    /**
     * Fotoğraf sıralamasını güncelle (auth + sahip kontrolü)
     */
    public function sirayiGuncelle(Request $request, int $ilanId): JsonResponse
    {
        $ilan = Ilan::where('emlakci_id', $request->user()->id)->findOrFail($ilanId);

        $validator = Validator::make($request->all(), [
            'siralar'         => 'required|array',
            'siralar.*.id'    => 'required|integer|exists:ilan_fotolar,id',
            'siralar.*.sira'  => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'basarili' => false,
                'mesaj'    => 'Doğrulama hatası.',
                'hatalar'  => $validator->errors(),
            ], 422);
        }

        foreach ($request->siralar as $item) {
            IlanFoto::where('id', $item['id'])
                ->where('ilan_id', $ilanId)
                ->update(['sira' => $item['sira']]);
        }

        return response()->json([
            'basarili' => true,
            'mesaj'    => 'Sıralama güncellendi.',
            'fotolar'  => $ilan->fotolar()->get()->map(function ($f) {
                $f->url = url("storage/ilanlar/{$f->dosya_adi}");
                return $f;
            }),
        ]);
    }
}
