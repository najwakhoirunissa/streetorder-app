<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Status Pesanan - Coffee Street</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        .kotak { background: #f3f3f3; padding: 12px; margin: 12px 0; }
        .besar { font-size: 22px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Pesanan Diterima</h1>
    <p>Nomor pesanan: <strong>{{ $pesanan->nomor_pesanan }}</strong><br>
       Atas nama: {{ $pesanan->nama_pemesan }} | Meja nomor {{ $pesanan->meja->nomor_meja }}</p>

    <div class="kotak">
        Status pesanan: <span class="besar" id="status-pesanan">{{ $labelPesanan[$pesanan->status_pesanan] }}</span><br>
        Pembayaran ({{ $pesanan->pembayaran->metode_bayar }}): <strong id="status-bayar">{{ $labelBayar[$pesanan->pembayaran->status_bayar] }}</strong>
    </div>

    @if ($pesanan->pembayaran->status_bayar == 'belum')
        @if ($pesanan->pembayaran->metode_bayar == 'tunai')
            <p>Silakan bayar di kasir dan sebutkan nomor pesanan <strong>{{ $pesanan->nomor_pesanan }}</strong>.</p>
        @else
            <p>Pembayaran online akan diaktifkan pada tahap integrasi Midtrans.</p>
        @endif
    @endif

    <table>
        <tr><th>Menu</th><th>Jumlah</th><th>Subtotal</th></tr>
        @foreach ($pesanan->detail as $d)
            <tr>
                <td>
                    {{ $d->menu->nama_menu }}
                    @if ($d->varian->count()) <br><small>{{ $d->varian->pluck('nama_varian')->implode(', ') }}</small> @endif
                    @if ($d->catatan) <br><small>Catatan: {{ $d->catatan }}</small> @endif
                </td>
                <td>{{ $d->jumlah }}</td>
                <td>Rp{{ number_format($d->subtotal, 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </table>
    <h3>Total: Rp{{ number_format($total, 0, ',', '.') }}</h3>

    <p><a href="{{ '/meja/' . $pesanan->meja->token_qr }}">Pesan lagi</a></p>

    <script>
        // Tanya server tiap 5 detik, lalu ubah tulisan status tanpa reload halaman
        setInterval(function () {
            fetch('/pesanan/{{ $pesanan->nomor_pesanan }}/status')
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    document.getElementById('status-pesanan').textContent = d.status_pesanan;
                    document.getElementById('status-bayar').textContent = d.status_bayar;
                });
        }, 5000);
    </script>
</body>
</html>