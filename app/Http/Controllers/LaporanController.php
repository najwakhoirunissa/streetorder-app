<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $dari   = $request->input('dari', now()->startOfMonth()->toDateString());
        $sampai = $request->input('sampai', now()->toDateString());

        $request->validate([
            'dari'   => 'nullable|date',
            'sampai' => 'nullable|date|after_or_equal:dari',
        ], [
            'sampai.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ]);

        // Dasar semua laporan: hanya pesanan LUNAS dan TIDAK dibatalkan
        $dasar = DB::table('pesanan as p')
            ->join('detail_pesanan as d', 'd.id_pesanan', '=', 'p.id_pesanan')
            ->join('pembayaran as b', 'b.id_pesanan', '=', 'p.id_pesanan')
            ->where('b.status_bayar', 'lunas')
            ->where('p.status_pesanan', '!=', 'dibatalkan')
            ->whereDate('p.waktu_pesan', '>=', $dari)
            ->whereDate('p.waktu_pesan', '<=', $sampai);

        $ringkasan = (clone $dasar)
            ->selectRaw('COUNT(DISTINCT p.id_pesanan) as jumlah_pesanan, COALESCE(SUM(d.subtotal), 0) as pendapatan')
            ->first();

        $harian = (clone $dasar)
            ->selectRaw('DATE(p.waktu_pesan) as tanggal, COUNT(DISTINCT p.id_pesanan) as jumlah_pesanan, SUM(d.subtotal) as pendapatan')
            ->groupByRaw('DATE(p.waktu_pesan)')
            ->orderBy('tanggal')
            ->get();

        $perMetode = (clone $dasar)
            ->selectRaw('b.metode_bayar, COUNT(DISTINCT p.id_pesanan) as jumlah_pesanan, SUM(d.subtotal) as pendapatan')
            ->groupBy('b.metode_bayar')
            ->get();

        $terlaris = (clone $dasar)
            ->join('menu as m', 'm.id_menu', '=', 'd.id_menu')
            ->selectRaw('m.nama_menu, SUM(d.jumlah) as terjual, SUM(d.subtotal) as pendapatan')
            ->groupBy('m.id_menu', 'm.nama_menu')
            ->orderByDesc('terjual')
            ->limit(10)
            ->get();

        return view('admin.laporan', compact('dari', 'sampai', 'ringkasan', 'harian', 'perMetode', 'terlaris'));
    }
}