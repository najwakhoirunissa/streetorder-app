<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $pesanan->nomor_pesanan }}</title>
    <style>
        body { font-family: "Courier New", monospace; font-size: 13px; width: 300px; margin: 0 auto; padding: 12px; }
        h2, p { margin: 4px 0; }
        .tengah { text-align: center; }
        .garis { border-top: 1px dashed #000; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 0; vertical-align: top; }
        td.kanan { text-align: right; white-space: nowrap; }
        .total td { font-weight: bold; font-size: 15px; }
        @media print { .tombol { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="tombol" style="margin-bottom:12px">
        <button onclick="window.print()">Cetak</button>
        <button onclick="window.close()">Tutup</button>
    </div>

    <div class="tengah">
        <h2>COFFEE STREET</h2>
        <p>Jl. Pogung Kidul, Sinduadi, Mlati, Sleman</p>
    </div>
    <div class="garis"></div>

    <p>No. Pesanan : {{ $pesanan->nomor_pesanan }}</p>
    <p>Tanggal     : {{ \Carbon\Carbon::parse($pesanan->waktu_pesan)->format('d-m-Y H:i') }}</p>
    <p>Meja        : {{ $pesanan->meja->nomor_meja }}</p>
    <p>Atas nama   : {{ $pesanan->nama_pemesan }}</p>
    <div class="garis"></div>

    <table>
        @foreach ($pesanan->detail as $d)
            <tr>
                <td colspan="2">{{ $d->menu->nama_menu }}@if ($d->varian->count()) ({{ $d->varian->pluck('nama_varian')->implode(', ') }}) @endif</td>
            </tr>
            <tr>
                <td>&nbsp;&nbsp;{{ $d->jumlah }} x {{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
                <td class="kanan">{{ number_format($d->subtotal, 0, ',', '.') }}</td>
            </tr>
            @if ($d->catatan)
                <tr><td colspan="2"><small>&nbsp;&nbsp;Catatan: {{ $d->catatan }}</small></td></tr>
            @endif
        @endforeach
    </table>

    <div class="garis"></div>
    <table class="total">
        <tr><td>TOTAL</td><td class="kanan">Rp{{ number_format($total, 0, ',', '.') }}</td></tr>
    </table>
    <div class="garis"></div>

    <p>Metode bayar : {{ ucfirst($pesanan->pembayaran->metode_bayar) }}</p>
    <p>Status bayar : {{ \App\Http\Controllers\PesananController::LABEL_BAYAR[$pesanan->pembayaran->status_bayar] }}</p>
    @if ($pesanan->pembayaran->waktu_lunas)
        <p>Waktu lunas  : {{ $pesanan->pembayaran->waktu_lunas->format('d-m-Y H:i') }}</p>
    @endif
    @if ($pesanan->status_pesanan == 'dibatalkan')
        <p><strong>*** PESANAN DIBATALKAN ***</strong></p>
    @endif

    <div class="garis"></div>
    <p class="tengah">Terima kasih!</p>
</body>
</html>