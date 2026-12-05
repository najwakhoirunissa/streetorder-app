<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Meja;
use App\Models\Menu;

class MenuController extends Controller
{
    public function index()
    {
        $kategori = Kategori::with('menu.varian')->get();
        return view('menu', compact('kategori'));
    }

    public function meja($token)
    {
        $meja = Meja::where('token_qr', $token)->first();

        if (!$meja) {
            abort(404, 'QR Code tidak valid');
        }

        session([
            'id_meja'    => $meja->id_meja,
            'nomor_meja' => $meja->nomor_meja,
            'token_qr'   => $meja->token_qr,
        ]);

        $kategori = Kategori::with('menu.varian')->get();
        return view('menu', compact('kategori', 'meja'));
    }

    // Halaman pilih varian untuk satu menu
    public function detail($id)
    {
        if (!session('id_meja')) {
            return redirect('/')->with('pesan', 'Scan QR Code di meja dulu untuk memesan.');
        }

        $menu = Menu::with('varian')->findOrFail($id);

        if ($menu->status_menu == 'habis') {
            return redirect('/meja/' . session('token_qr'))->with('pesan', $menu->nama_menu . ' sedang habis.');
        }

        $kelompok = $menu->varian->groupBy('jenis_varian');

        return view('detail', compact('menu', 'kelompok'));
    }
}