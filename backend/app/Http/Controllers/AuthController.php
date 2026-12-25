<?php

namespace App\Http\Controllers;

use App\Models\Emlakci;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    /**
     * Emlakçı girişi - Sanctum token oluştur
     */
    public function giris(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required|string|min:6',
        ], [
            'email.required'    => 'E-posta adresi zorunludur.',
            'email.email'       => 'Geçerli bir e-posta adresi giriniz.',
            'password.required' => 'Şifre zorunludur.',
            'password.min'      => 'Şifre en az 6 karakter olmalıdır.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'basarili' => false,
                'mesaj'    => 'Doğrulama hatası.',
                'hatalar'  => $validator->errors(),
            ], 422);
        }

        $emlakci = Emlakci::where('email', $request->email)->first();

        if (!$emlakci || !Hash::check($request->password, $emlakci->password)) {
            return response()->json([
                'basarili' => false,
                'mesaj'    => 'E-posta veya şifre hatalı.',
            ], 401);
        }

        if (!$emlakci->aktif) {
            return response()->json([
                'basarili' => false,
                'mesaj'    => 'Hesabınız aktif değil. Lütfen yönetici ile iletişime geçin.',
            ], 403);
        }

        // Mevcut tokenları sil ve yeni token oluştur
        $emlakci->tokens()->delete();
        $token = $emlakci->createToken('emlakci-token')->plainTextToken;

        return response()->json([
            'basarili' => true,
            'mesaj'    => 'Giriş başarılı.',
            'token'    => $token,
            'emlakci'  => [
                'id'       => $emlakci->id,
                'ad'       => $emlakci->ad,
                'soyad'    => $emlakci->soyad,
                'email'    => $emlakci->email,
                'telefon'  => $emlakci->telefon,
                'foto_url' => $emlakci->foto_url,
            ],
        ]);
    }

    /**
     * Çıkış - mevcut token iptal et
     */
    public function cikis(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'basarili' => true,
            'mesaj'    => 'Çıkış başarılı.',
        ]);
    }

    /**
     * Giriş yapmış emlakçının bilgilerini döner
     */
    public function profil(Request $request): JsonResponse
    {
        $emlakci = $request->user();

        return response()->json([
            'basarili' => true,
            'emlakci'  => [
                'id'           => $emlakci->id,
                'ad'           => $emlakci->ad,
                'soyad'        => $emlakci->soyad,
                'email'        => $emlakci->email,
                'telefon'      => $emlakci->telefon,
                'foto_url'     => $emlakci->foto_url,
                'ilan_sayisi'  => $emlakci->ilanlar()->count(),
                'aktif_ilan'   => $emlakci->ilanlar()->where('aktif', true)->count(),
            ],
        ]);
    }

    /**
     * Profil bilgilerini güncelle
     */
    public function profilGuncelle(Request $request): JsonResponse
    {
        $emlakci = $request->user();

        $validator = Validator::make($request->all(), [
            'ad'       => 'sometimes|required|string|max:100',
            'soyad'    => 'sometimes|required|string|max:100',
            'telefon'  => 'sometimes|nullable|string|max:20',
            'password' => 'sometimes|nullable|string|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'basarili' => false,
                'mesaj'    => 'Doğrulama hatası.',
                'hatalar'  => $validator->errors(),
            ], 422);
        }

        $data = $request->only(['ad', 'soyad', 'telefon']);

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        // Profil fotoğrafı yükleme
        if ($request->hasFile('foto')) {
            $foto = $request->file('foto');
            $dosyaAdi = time() . '_' . $emlakci->id . '.' . $foto->getClientOriginalExtension();
            $foto->storeAs('emlakci', $dosyaAdi, 'public');
            $data['foto'] = $dosyaAdi;
        }

        $emlakci->update($data);

        return response()->json([
            'basarili' => true,
            'mesaj'    => 'Profil güncellendi.',
            'emlakci'  => [
                'id'       => $emlakci->id,
                'ad'       => $emlakci->ad,
                'soyad'    => $emlakci->soyad,
                'email'    => $emlakci->email,
                'telefon'  => $emlakci->telefon,
                'foto_url' => $emlakci->foto_url,
            ],
        ]);
    }
}
