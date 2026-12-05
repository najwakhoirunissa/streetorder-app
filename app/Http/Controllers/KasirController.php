<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KasirController extends Controller
{
    private function ambilPesanan()
    {
        return Pesanan::with(['detail.menu', 'detail.varian', 'pembayaran', 'meja'])
            ->whereIn('status_pesanan', ['menunggu_pembayaran', 'menunggu', 'diproses', 'siap'])
            ->whereHas('pembayaran', function ($q) {
                $q->where(function ($w) {
                    $w->where('status_bayar', 'lunas')->orWhere('metode_bayar', 'tunai');
                });
            })
            ->orderBy('waktu_pesan')
            ->get();
    }

    public function dashboard()
    {
        return view('kasir.dashboard', [
            'daftar' => $this->ambilPesanan(),
            'label'  => PesananController::LABEL_PESANAN,
        ]);
    }

    // Dipanggil JavaScript tiap 5 detik, hanya mengembalikan potongan HTML daftar pesanan
    public function daftar()
    {
        return view('kasir._daftar', [
            'daftar' => $this->ambilPesanan(),
            'label'  => PesananController::LABEL_PESANAN,
        ]);
    }

    public function lunas($id)
    {
        $pesanan = Pesanan::with('pembayaran')->findOrFail($id);

        if ($pesanan->pembayaran->metode_bayar == 'tunai'
            && $pesanan->pembayaran->status_bayar == 'belum'
            && $pesanan->status_pesanan == 'menunggu_pembayaran') {

            DB::transaction(function () use ($pesanan) {
                $pesanan->pembayaran->update([
                    'status_bayar' => 'lunas',
                    'waktu_lunas'  => now(),
                ]);
                $pesanan->update(['status_pesanan' => 'menunggu']);
            });
        }

        return back();
    }

    public function ubahStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:diproses,siap,selesai',
        ]);

        $pesanan = Pesanan::findOrFail($id);

        // Validasi urutan dari SRS: hanya boleh maju satu langkah
        $berikutnya = [
            'menunggu' => 'diproses',
            'diproses' => 'siap',
            'siap'     => 'selesai',
        ];

        if (($berikutnya[$pesanan->status_pesanan] ?? null) === $request->status) {
            $pesanan->update(['status_pesanan' => $request->status]);
        }

        return back();
    }

    public function batal(Request $request, $id)
    {
        $request->validate([
            'alasan' => 'required|string|max:255',
        ], [
            'alasan.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        $pesanan = Pesanan::findOrFail($id);

        if (in_array($pesanan->status_pesanan, ['menunggu_pembayaran', 'menunggu', 'diproses', 'siap'])) {
            $pesanan->update([
                'status_pesanan'    => 'dibatalkan',
                'alasan_pembatalan' => $request->alasan,
            ]);
        }

        return back();
    }

    // ---------- BARU: struk dan riwayat ----------

    public function struk($id)
    {
        $pesanan = Pesanan::with(['detail.menu', 'detail.varian', 'pembayaran', 'meja'])->findOrFail($id);
        $total   = $pesanan->detail->sum('subtotal');

        return view('kasir.struk', compact('pesanan', 'total'));
    }

    public function riwayat()
    {
        $daftar = Pesanan::with(['pembayaran', 'meja', 'detail'])
            ->whereDate('waktu_pesan', today())
            ->orderByDesc('waktu_pesan')
            ->get();

        return view('kasir.riwayat', [
            'daftar' => $daftar,
            'label'  => PesananController::LABEL_PESANAN,
        ]);
    }
}