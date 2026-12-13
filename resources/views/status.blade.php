<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Status Pesanan - Coffee Street</title>
    <link rel="stylesheet" href="/css/streetorder.css">
</head>
<body>
    @php
        $bayar = $pesanan->pembayaran;
        $perluBayar = $bayar->metode_bayar == 'online'
            && $bayar->status_bayar == 'belum'
            && $pesanan->status_pesanan == 'menunggu_pembayaran';
        $qrUrl = ($bayar->referensi_gateway && str_starts_with($bayar->referensi_gateway, 'http'))
            ? $bayar->referensi_gateway : null;
    @endphp

    <h1>Pesanan Diterima</h1>
    <p>Nomor pesanan: <strong>{{ $pesanan->nomor_pesanan }}</strong><br>
       Atas nama: {{ $pesanan->nama_pemesan }} | Meja nomor {{ $pesanan->meja->nomor_meja }}</p>

    <div class="kotak">
        Status pesanan: <span class="besar" id="status-pesanan">{{ $labelPesanan[$pesanan->status_pesanan] }}</span><br>
        Pembayaran ({{ $bayar->metode_bayar }}): <strong id="status-bayar">{{ $labelBayar[$bayar->status_bayar] }}</strong>
    </div>

    @if ($bayar->status_bayar == 'belum' && $bayar->metode_bayar == 'tunai')
        <p>Silakan bayar di kasir dan sebutkan nomor pesanan <strong>{{ $pesanan->nomor_pesanan }}</strong>.</p>
    @endif

    @if ($bayar->metode_bayar == 'online')
        <div id="area-bayar" class="qris" style="{{ $perluBayar ? '' : 'display:none' }}">
            <p>Bayar dengan <strong>QRIS</strong> sebelum pukul
               <strong>{{ $bayar->batas_waktu ? $bayar->batas_waktu->format('H:i') : '-' }}</strong>,
               atau pesanan dibatalkan otomatis.</p>

            <div id="area-qr" style="{{ $qrUrl ? '' : 'display:none' }}">
                <img id="gambar-qr" alt="QRIS" style="width:260px; max-width:100%;" @if ($qrUrl) src="{{ $qrUrl }}" @endif>
                <p><strong>Total: Rp{{ number_format($total, 0, ',', '.') }}</strong></p>
                <p><small>Scan dengan GoPay, OVO, DANA, ShopeePay, atau m-banking. Halaman ini berubah sendiri setelah pembayaran berhasil.</small></p>
            </div>

            <button id="btn-bayar" type="button" style="{{ $qrUrl ? 'display:none' : '' }}">Tampilkan QRIS</button>
        </div>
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
            fetch('/pesanan/{{ $pesanan->nomor_pesanan }}/status', { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!d.status_pesanan) { return; }

                    document.getElementById('status-pesanan').textContent = d.status_pesanan;
                    document.getElementById('status-bayar').textContent = d.status_bayar;

                    var area = document.getElementById('area-bayar');
                    if (area) { area.style.display = d.perlu_bayar ? '' : 'none'; }
                })
                .catch(function () {});
        }, 5000);

        // Tombol QRIS: minta server membuat QR lalu tampilkan gambarnya
        var tombol = document.getElementById('btn-bayar');
        if (tombol) {
            tombol.addEventListener('click', function () {
                tombol.disabled = true;

                fetch('/pesanan/{{ $pesanan->nomor_pesanan }}/qris', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                })
                .then(function (r) {
                    return r.json()
                        .catch(function () { return {}; })
                        .then(function (d) { d._kode = r.status; return d; });
                })
                .then(function (d) {
                    tombol.disabled = false;

                    if (!d.qr) {
                        // Tampilkan alasan asli dari server + kode HTTP
                        alert((d.pesan || d.message || 'Gagal membuat QRIS.') + ' (kode ' + d._kode + ')');
                        return;
                    }

                    document.getElementById('gambar-qr').src = d.qr;
                    document.getElementById('area-qr').style.display = '';
                    tombol.style.display = 'none';
                })
                .catch(function () {
                    tombol.disabled = false;
                    alert('Tidak dapat terhubung ke server.');
                });
            });
        }
    </script>
</body>
</html>