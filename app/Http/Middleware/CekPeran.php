<?php

namespace App\Http\Middleware;

use App\Models\Akun;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekPeran
{
    public function handle(Request $request, Closure $next, ...$peran): Response
    {
        if (!session('akun_id')) {
            return redirect('/login');
        }

        // Cek ke database setiap halaman: akun nonaktif langsung terlempar
        $akun = Akun::find(session('akun_id'));

        if (!$akun || !$akun->status_aktif) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors(['login' => 'Akun tidak aktif atau tidak ditemukan.']);
        }

        if (!in_array($akun->peran, $peran)) {
            abort(403, 'Anda tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }
}