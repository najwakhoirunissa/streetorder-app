<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function form()
    {
        if (session('akun_id')) {
            return redirect(session('akun_peran') == 'admin' ? '/admin/menu' : '/kasir');
        }
        return view('login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => ['required', 'max:50', 'regex:/^[a-z0-9]+$/'],
            'password' => ['required', 'string'],
        ], [
            'username.regex' => 'Username hanya boleh huruf kecil dan angka.',
        ]);

        $akun = Akun::where('username', $request->username)
            ->where('status_aktif', true)
            ->first();

        if (!$akun || !Hash::check($request->password, $akun->password_hash)) {
            return back()
                ->withErrors(['login' => 'Username atau password salah.'])
                ->withInput($request->only('username'));
        }

        $request->session()->regenerate();

        session([
            'akun_id'       => $akun->id_akun,
            'akun_username' => $akun->username,
            'akun_peran'    => $akun->peran,
        ]);

       return redirect(session('akun_peran') == 'admin' ? '/admin/menu' : '/kasir');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}