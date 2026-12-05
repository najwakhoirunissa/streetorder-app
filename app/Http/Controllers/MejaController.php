<?php

namespace App\Http\Controllers;

use App\Models\Meja;
use App\Models\Pesanan;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MejaController extends Controller
{
    // Membuat gambar QR Code (format SVG) dari sebuah alamat URL
    private function buatQr($url, $ukuran)
    {
        $renderer = new ImageRenderer(new RendererStyle($ukuran), new SvgImageBackEnd());
        $svg = (new Writer($renderer))->writeString($url);

        return preg_replace('/^<\?xml.*?\?>\s*/s', '', $svg);
    }

    private function daftarMeja($ukuran)
    {
        $daftar = Meja::orderByRaw('CAST(nomor_meja AS UNSIGNED), nomor_meja')->get();

        foreach ($daftar as $m) {
            $m->url = url('/meja/' . $m->token_qr);
            $m->qr  = $this->buatQr($m->url, $ukuran);
        }

        return $daftar;
    }

    public function index()
    {
        return view('admin.meja.index', ['daftar' => $this->daftarMeja(120)]);
    }

    public function cetak()
    {
        return view('admin.meja.cetak', ['daftar' => $this->daftarMeja(240)]);
    }

    public function simpan(Request $request)
    {
        $request->validate([
            'nomor_meja' => ['required', 'max:10', 'regex:/^[A-Za-z0-9]+$/', 'unique:meja,nomor_meja'],
        ], [
            'nomor_meja.regex'  => 'Nomor meja hanya boleh huruf dan angka.',
            'nomor_meja.unique' => 'Nomor meja sudah ada.',
        ]);

        Meja::create([
            'nomor_meja' => $request->nomor_meja,
            'token_qr'   => 'tkn-' . Str::lower(Str::random(20)),
        ]);

        return back()->with('pesan', 'Meja ' . $request->nomor_meja . ' ditambahkan, QR Code sudah dibuat.');
    }

    public function unduh($id)
    {
        $meja = Meja::findOrFail($id);
        $svg  = $this->buatQr(url('/meja/' . $meja->token_qr), 600);

        return response($svg, 200, [
            'Content-Type'        => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="qr-meja-' . $meja->nomor_meja . '.svg"',
        ]);
    }

    public function tokenBaru($id)
    {
        $meja = Meja::findOrFail($id);
        $meja->token_qr = 'tkn-' . Str::lower(Str::random(20));
        $meja->save();

        return back()->with('pesan', 'Token meja ' . $meja->nomor_meja . ' diganti. QR Code lama tidak berlaku lagi, cetak ulang.');
    }

    public function hapus($id)
    {
        $meja = Meja::findOrFail($id);

        if (Pesanan::where('id_meja', $id)->exists()) {
            return back()->withErrors([
                'hapus' => 'Meja ' . $meja->nomor_meja . ' sudah punya riwayat pesanan sehingga tidak bisa dihapus. Ganti token saja kalau QR-nya bermasalah.',
            ]);
        }

        $meja->delete();

        return back()->with('pesan', 'Meja dihapus.');
    }
}