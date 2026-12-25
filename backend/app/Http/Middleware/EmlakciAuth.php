<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EmlakciAuth
{
    /**
     * Handle an incoming request.
     * Sanctum token doğrulamasının üzerine ek kontroller ekler:
     * - Emlakçının aktif olup olmadığını kontrol eder
     */
    public function handle(Request $request, Closure $next): Response
    {
        // auth:sanctum middleware zaten token kontrolü yapıyor,
        // bu middleware ondan sonra çalışır.
        $emlakci = $request->user();

        if (!$emlakci) {
            return response()->json([
                'basarili' => false,
                'mesaj'    => 'Oturum açmanız gerekiyor.',
            ], 401);
        }

        if (!$emlakci->aktif) {
            return response()->json([
                'basarili' => false,
                'mesaj'    => 'Hesabınız devre dışı bırakıldı.',
            ], 403);
        }

        return $next($request);
    }
}
