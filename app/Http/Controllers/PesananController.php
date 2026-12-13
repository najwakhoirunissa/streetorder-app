<?php

namespace App\Http\Controllers;

use App\Services\MidtransService;
use App\Models\Menu;
use App\Models\VarianMenu;
use App\Models\Pesanan;
use App\Models\DetailPesanan;
use App\Models\Pembayaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PesananController extends Controller
{
    const LABEL_PESANAN = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'menunggu'            => 'Menunggu',
        'diproses'            => 'Diproses',
        'siap'                => 'Siap',
        'selesai'             => 'Selesai',
        'dibatalkan'          => 'Dibatalkan',
    ];

    const LABEL_BAYAR = [
        'belum'        => 'Belum dibayar',
        'lunas'        => 'Lunas',
        'kedaluwarsa'  => 'Kedaluwarsa',
    ];

    public function checkout()
    {
        $keranjang = session('keranjang', []);

        if (!session('id_meja') || count($keranjang) == 0) {
            return redirect('/keranjang');
        }

        $total = 0;
        foreach ($keranjang as $item) {
            $total += $item['harga'] * $item['jumlah'];
        }

        return view('checkout', compact('keranjang', 'total'));
    }

    public function simpan(Request $request)
    {
        $request->validate([
            'nama_pemesan' => 'required|string|max:100',
            'metode_bayar' => 'required|in:tunai,online',
        ]);

        $keranjang = session('keranjang', []);
        $idMeja    = session('id_meja');

        if (!$idMeja || count($keranjang) == 0) {
            return redirect('/keranjang');
        }

        // Ambil menu dan varian terbaru dari database (jangan percaya data session)
        $idMenu = collect($keranjang)->map(function ($i, $k) {
            return $i['id_menu'] ?? (int) $k;
        })->unique()->values();
        $menus = Menu::whereIn('id_menu', $idMenu)->get()->keyBy('id_menu');

        $idVarian = collect($keranjang)->flatMap(function ($i) {
            return collect($i['varian'] ?? [])->pluck('id');
        })->unique()->values();
        $varians = VarianMenu::whereIn('id_varian', $idVarian)->get()->keyBy('id_varian');

        foreach ($keranjang as $k => $item) {
            $m = $item['id_menu'] ?? (int) $k;

            if (!isset($menus[$m]) || $menus[$m]->status_menu == 'habis') {
                return redirect('/keranjang')->withErrors([
                    'stok' => $item['nama'] . ' sudah habis, hapus dulu dari keranjang.',
                ]);
            }

            foreach ($item['varian'] ?? [] as $v) {
                if (!isset($varians[$v['id']]) || $varians[$v['id']]->id_menu != $m) {
                    return redirect('/keranjang')->withErrors([
                        'stok' => $item['nama'] . ': pilihan varian sudah berubah, hapus lalu pilih ulang.',
                    ]);
                }
            }
        }

        $pesanan = DB::transaction(function () use ($request, $keranjang, $menus, $varians, $idMeja) {
            $urut  = Pesanan::whereDate('waktu_pesan', today())->count() + 1;
            $nomor = 'SO-' . date('Ymd') . '-' . str_pad($urut, 3, '0', STR_PAD_LEFT);

            $pesanan = Pesanan::create([
                'id_meja'        => $idMeja,
                'nomor_pesanan'  => $nomor,
                'nama_pemesan'   => $request->nama_pemesan,
                'status_pesanan' => 'menunggu_pembayaran',
                'waktu_pesan'    => now(),
            ]);

            foreach ($keranjang as $k => $item) {
                $menu       = $menus[$item['id_menu'] ?? (int) $k];
                $varianItem = collect($item['varian'] ?? [])->map(function ($v) use ($varians) {
                    return $varians[$v['id']];
                });

                // harga satuan = harga menu + tambahan varian
                $harga = (float) $menu->harga + (float) $varianItem->sum('harga_tambahan');

                $detail = DetailPesanan::create([
                    'id_pesanan'   => $pesanan->id_pesanan,
                    'id_menu'      => $menu->id_menu,
                    'jumlah'       => $item['jumlah'],
                    'catatan'      => $item['catatan'] ?: null,
                    'harga_satuan' => $harga,
                    'subtotal'     => $harga * $item['jumlah'],
                ]);

                foreach ($varianItem as $v) {
                    DB::table('detail_varian')->insert([
                        'id_detail'      => $detail->id_detail,
                        'id_varian'      => $v->id_varian,
                        'harga_tambahan' => $v->harga_tambahan,
                    ]);
                }
            }

            Pembayaran::create([
                'id_pesanan'   => $pesanan->id_pesanan,
                'metode_bayar' => $request->metode_bayar,
                'status_bayar' => 'belum',
                'batas_waktu'  => $request->metode_bayar == 'online' ? now()->addMinutes(30) : null,
            ]);

            return $pesanan;
        });

        session()->forget('keranjang');

        return redirect('/pesanan/' . $pesanan->nomor_pesanan);
    }

    public function status($nomor, MidtransService $midtrans)
    {
        // Sinkronkan dulu dengan Midtrans (untuk pesanan online yang belum lunas)
        $midtrans->sinkron(Pesanan::with('pembayaran')->where('nomor_pesanan', $nomor)->firstOrFail());

        $pesanan = Pesanan::with(['detail.menu', 'detail.varian', 'pembayaran', 'meja'])
            ->where('nomor_pesanan', $nomor)->firstOrFail();

        $total = $pesanan->detail->sum('subtotal');

        return view('status', [
            'pesanan'      => $pesanan,
            'total'        => $total,
            'labelPesanan' => self::LABEL_PESANAN,
            'labelBayar'   => self::LABEL_BAYAR,
        ]);
    }

    // Dipanggil JavaScript tiap beberapa detik (AJAX polling)
    public function statusJson($nomor, MidtransService $midtrans)
    {
        $pesanan = Pesanan::with('pembayaran')->where('nomor_pesanan', $nomor)->firstOrFail();

        $midtrans->sinkron($pesanan);
        $pesanan->refresh();

        $bayar = $pesanan->pembayaran;

        return response()->json([
            'status_pesanan' => self::LABEL_PESANAN[$pesanan->status_pesanan] ?? $pesanan->status_pesanan,
            'status_bayar'   => self::LABEL_BAYAR[$bayar->status_bayar] ?? $bayar->status_bayar,
            'perlu_bayar'    => $bayar->metode_bayar === 'online'
                                && $bayar->status_bayar === 'belum'
                                && $pesanan->status_pesanan === 'menunggu_pembayaran',
        ]);
    }

    // Dipanggil tombol "Tampilkan QRIS": membuat QR lewat Midtrans lalu mengirim alamat gambarnya
    public function qris($nomor, MidtransService $midtrans)
    {
        $pesanan = Pesanan::with('pembayaran')->where('nomor_pesanan', $nomor)->firstOrFail();
        $bayar   = $pesanan->pembayaran;

        if ($bayar->metode_bayar !== 'online'
            || $bayar->status_bayar !== 'belum'
            || $pesanan->status_pesanan !== 'menunggu_pembayaran') {
            return response()->json(['pesan' => 'Pesanan ini tidak perlu dibayar dengan QRIS.'], 422);
        }

        try {
            $url = $midtrans->buatQris($pesanan);
        } catch (\Throwable $e) {
            return response()->json(['pesan' => $e->getMessage()], 500);
        }

        return response()->json(['qr' => $url]);
    }
}