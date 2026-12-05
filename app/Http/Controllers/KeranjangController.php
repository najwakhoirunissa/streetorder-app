<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\Request;

class KeranjangController extends Controller
{
    public function index()
    {
        $keranjang = session('keranjang', []);

        $total = 0;
        foreach ($keranjang as $item) {
            $total += $item['harga'] * $item['jumlah'];
        }

        return view('keranjang', compact('keranjang', 'total'));
    }

    public function tambah(Request $request, $id)
    {
        // Nomor meja harus dari QR Code, jadi wajib scan dulu
        if (!session('id_meja')) {
            return redirect('/')->with('pesan', 'Scan QR Code di meja dulu untuk memesan.');
        }

        $menu = Menu::with('varian')->findOrFail($id);

        if ($menu->status_menu == 'habis') {
            return redirect('/meja/' . session('token_qr'))->with('pesan', $menu->nama_menu . ' sedang habis.');
        }

        // Varian yang dipilih pelanggan (id-nya saja, datanya diambil dari database)
        $dipilih  = collect($request->input('varian', []))->flatten()->map(function ($v) { return (int) $v; })->unique();
        $terpilih = $menu->varian->whereIn('id_varian', $dipilih->all());

        // Ada id varian yang bukan milik menu ini
        if ($terpilih->count() !== $dipilih->count()) {
            return back()->withErrors(['varian' => 'Pilihan varian tidak valid.']);
        }

        // Ukuran, suhu, gula, es: wajib tepat satu. Tambahan: bebas.
        foreach ($menu->varian->groupBy('jenis_varian') as $jenis => $opsi) {
            $jumlahPilih = $terpilih->where('jenis_varian', $jenis)->count();
            if ($jenis != 'tambahan' && $jumlahPilih != 1) {
                return back()->withErrors(['varian' => 'Pilih satu opsi untuk ' . $jenis . '.']);
            }
        }

        // Menu sama + varian beda = item terpisah di keranjang
        $kunci = $id . ($terpilih->isEmpty() ? '' : '_' . $terpilih->pluck('id_varian')->sort()->implode('_'));

        $keranjang = session('keranjang', []);

        if (isset($keranjang[$kunci])) {
            $keranjang[$kunci]['jumlah']++;
        } else {
            $keranjang[$kunci] = [
                'id_menu' => $menu->id_menu,
                'nama'    => $menu->nama_menu,
                'harga'   => (float) $menu->harga + (float) $terpilih->sum('harga_tambahan'),
                'varian'  => $terpilih->map(function ($v) {
                    return [
                        'id'       => $v->id_varian,
                        'jenis'    => $v->jenis_varian,
                        'nama'     => $v->nama_varian,
                        'tambahan' => (float) $v->harga_tambahan,
                    ];
                })->values()->all(),
                'jumlah'  => 1,
                'catatan' => '',
            ];
        }

        session(['keranjang' => $keranjang]);

        return redirect('/meja/' . session('token_qr'))->with('pesan', $menu->nama_menu . ' ditambahkan ke keranjang.');
    }

    public function ubah(Request $request, $id)
    {
        // Aturan dari SRS: jumlah bilangan bulat minimal 1, catatan maksimal 100 karakter
        $request->validate([
            'jumlah'  => 'required|integer|min:1',
            'catatan' => 'nullable|string|max:100',
        ]);

        $keranjang = session('keranjang', []);

        if (isset($keranjang[$id])) {
            $keranjang[$id]['jumlah']  = (int) $request->jumlah;
            $keranjang[$id]['catatan'] = $request->catatan ?? '';
            session(['keranjang' => $keranjang]);
        }

        return redirect('/keranjang');
    }

    public function hapus($id)
    {
        $keranjang = session('keranjang', []);
        unset($keranjang[$id]);
        session(['keranjang' => $keranjang]);

        return redirect('/keranjang');
    }
}