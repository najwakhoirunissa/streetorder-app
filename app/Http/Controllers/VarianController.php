<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\VarianMenu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VarianController extends Controller
{
    const JENIS = ['ukuran', 'suhu', 'gula', 'es', 'tambahan'];

    public function index($idMenu)
    {
        $menu = Menu::with('varian')->findOrFail($idMenu);

        return view('admin.varian', ['menu' => $menu, 'jenis' => self::JENIS]);
    }

    public function simpan(Request $request, $idMenu)
    {
        Menu::findOrFail($idMenu);

        $data = $request->validate([
            'jenis_varian'   => 'required|in:' . implode(',', self::JENIS),
            'nama_varian'    => 'required|string|max:50',
            'harga_tambahan' => 'required|numeric|min:0|max:9999999',
        ]);

        $data['id_menu'] = $idMenu;
        VarianMenu::create($data);

        return back()->with('pesan', 'Varian ditambahkan.');
    }

    public function perbarui(Request $request, $idMenu, $id)
    {
        $varian = VarianMenu::where('id_menu', $idMenu)->findOrFail($id);

        $data = $request->validate([
            'nama_varian'    => 'required|string|max:50',
            'harga_tambahan' => 'required|numeric|min:0|max:9999999',
        ]);

        $varian->update($data);

        return back()->with('pesan', 'Varian diperbarui. Pesanan lama tidak berubah.');
    }

    public function hapus($idMenu, $id)
    {
        $varian = VarianMenu::where('id_menu', $idMenu)->findOrFail($id);

        // Varian yang pernah dipesan tidak boleh dihapus (menjaga riwayat transaksi)
        if (DB::table('detail_varian')->where('id_varian', $id)->exists()) {
            return back()->withErrors([
                'hapus' => 'Varian ' . $varian->nama_varian . ' sudah pernah dipesan sehingga tidak bisa dihapus.',
            ]);
        }

        $varian->delete();

        return back()->with('pesan', 'Varian dihapus.');
    }
}