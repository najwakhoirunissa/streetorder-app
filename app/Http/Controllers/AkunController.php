<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AkunController extends Controller
{
    private function aturanPassword()
    {
        return ['required', 'string', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/', 'regex:/[^A-Za-z0-9]/'];
    }

    private $pesanPassword = [
        'password.min'   => 'Password minimal 8 karakter.',
        'password.regex' => 'Password harus berisi huruf, angka, dan karakter khusus (contoh: !, @, #).',
    ];

    public function index()
    {
        $akun = Akun::where('peran', 'kasir')->orderBy('username')->get();
        return view('admin.akun', compact('akun'));
    }

    public function simpan(Request $request)
    {
        $request->validate([
            'username' => ['required', 'max:50', 'regex:/^[a-z0-9]+$/', 'unique:akun,username'],
            'password' => $this->aturanPassword(),
        ], array_merge($this->pesanPassword, [
            'username.regex'  => 'Username hanya boleh huruf kecil dan angka.',
            'username.unique' => 'Username sudah dipakai.',
        ]));

        Akun::create([
            'username'      => $request->username,
            'password_hash' => Hash::make($request->password),
            'peran'         => 'kasir',
            'status_aktif'  => true,
        ]);

        return back()->with('pesan', 'Akun kasir ' . $request->username . ' dibuat.');
    }

    public function resetPassword(Request $request, $id)
    {
        $akun = Akun::where('peran', 'kasir')->findOrFail($id);

        $request->validate(['password' => $this->aturanPassword()], $this->pesanPassword);

        $akun->password_hash = Hash::make($request->password);
        $akun->save();

        return back()->with('pesan', 'Password ' . $akun->username . ' berhasil direset.');
    }

    public function ubahStatus($id)
    {
        $akun = Akun::where('peran', 'kasir')->findOrFail($id);

        $akun->status_aktif = !$akun->status_aktif;
        $akun->save();

        return back()->with('pesan', 'Akun ' . $akun->username . ($akun->status_aktif ? ' diaktifkan.' : ' dinonaktifkan.'));
    }
}