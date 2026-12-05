<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Kategori;
use App\Models\DetailPesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminController extends Controller
{
    // ================= MENU =================

    public function menuIndex()
    {
        $kategori = Kategori::with('menu')->orderBy('nama_kategori')->get();
        return view('admin.menu.index', compact('kategori'));
    }

    public function menuBuat()
    {
        return view('admin.menu.form', [
            'menu'     => new Menu(),
            'kategori' => Kategori::orderBy('nama_kategori')->get(),
        ]);
    }

    public function menuSimpan(Request $request)
    {
        $data = $this->validasiMenu($request);
        $this->isiMenu(new Menu(), $data, $request);

        return redirect('/admin/menu')->with('pesan', 'Menu berhasil ditambahkan.');
    }

    public function menuUbah($id)
    {
        return view('admin.menu.form', [
            'menu'     => Menu::findOrFail($id),
            'kategori' => Kategori::orderBy('nama_kategori')->get(),
        ]);
    }

    public function menuPerbarui(Request $request, $id)
    {
        $menu = Menu::findOrFail($id);
        $data = $this->validasiMenu($request);
        $this->isiMenu($menu, $data, $request);

        return redirect('/admin/menu')->with('pesan', 'Menu berhasil diperbarui.');
    }

    public function menuStatus($id)
    {
        $menu = Menu::findOrFail($id);
        $menu->status_menu = $menu->status_menu == 'tersedia' ? 'habis' : 'tersedia';
        $menu->save();

        return back()->with('pesan', $menu->nama_menu . ' sekarang berstatus ' . $menu->status_menu . '.');
    }

    public function menuHapus($id)
    {
        $menu = Menu::findOrFail($id);

        // Menu yang sudah pernah dipesan tidak boleh dihapus (menjaga riwayat transaksi)
        if (DetailPesanan::where('id_menu', $id)->exists()) {
            return back()->withErrors([
                'hapus' => $menu->nama_menu . ' sudah pernah dipesan sehingga tidak bisa dihapus. Tandai Habis saja.',
            ]);
        }

        if ($menu->foto) {
            Storage::disk('public')->delete($menu->foto);
        }
        $menu->delete();

        return back()->with('pesan', 'Menu berhasil dihapus.');
    }

    private function validasiMenu(Request $request)
    {
        return $request->validate([
            'nama_menu'   => 'required|string|max:100',
            'id_kategori' => 'required|exists:kategori,id_kategori',
            'harga'       => 'required|numeric|min:0|max:99999999',
            'deskripsi'   => 'nullable|string|max:1000',
            'status_menu' => 'required|in:tersedia,habis',
            'foto'        => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'foto.max'   => 'Ukuran foto maksimal 2 MB.',
            'foto.image' => 'File harus berupa gambar.',
        ]);
    }

    private function isiMenu(Menu $menu, array $data, Request $request)
    {
        $menu->nama_menu   = $data['nama_menu'];
        $menu->id_kategori = $data['id_kategori'];
        $menu->harga       = $data['harga'];
        $menu->deskripsi   = $data['deskripsi'] ?? null;
        $menu->status_menu = $data['status_menu'];

        if ($request->hasFile('foto')) {
            if ($menu->foto) {
                Storage::disk('public')->delete($menu->foto);
            }
            $menu->foto = $request->file('foto')->store('menu', 'public');
        }

        $menu->save();
    }

    // ================= KATEGORI =================

    public function kategoriIndex()
    {
        $kategori = Kategori::withCount('menu')->orderBy('nama_kategori')->get();
        return view('admin.kategori', compact('kategori'));
    }

    public function kategoriSimpan(Request $request)
    {
        $request->validate([
            'nama_kategori' => 'required|string|max:50|unique:kategori,nama_kategori',
        ], [
            'nama_kategori.unique' => 'Nama kategori sudah ada.',
        ]);

        Kategori::create(['nama_kategori' => $request->nama_kategori]);

        return back()->with('pesan', 'Kategori ditambahkan.');
    }

    public function kategoriPerbarui(Request $request, $id)
    {
        $request->validate([
            'nama_kategori' => [
                'required', 'string', 'max:50',
                Rule::unique('kategori', 'nama_kategori')->ignore($id, 'id_kategori'),
            ],
        ], [
            'nama_kategori.unique' => 'Nama kategori sudah ada.',
        ]);

        Kategori::findOrFail($id)->update(['nama_kategori' => $request->nama_kategori]);

        return back()->with('pesan', 'Kategori diperbarui.');
    }

    public function kategoriHapus($id)
    {
        $kategori = Kategori::findOrFail($id);

        if (Menu::where('id_kategori', $id)->exists()) {
            return back()->withErrors([
                'hapus' => 'Kategori ' . $kategori->nama_kategori . ' masih berisi menu, pindahkan atau hapus menunya dulu.',
            ]);
        }

        $kategori->delete();

        return back()->with('pesan', 'Kategori dihapus.');
    }
}