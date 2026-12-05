<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checkout - Coffee Street</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        .error { background: #fde8e8; padding: 8px; margin: 8px 0; }
        label { display: block; margin: 12px 0 4px; }
        input[type=text] { width: 100%; padding: 8px; box-sizing: border-box; }
        button { padding: 10px 16px; margin-top: 16px; }
    </style>
</head>
<body>
    <h1>Checkout</h1>
    <p><strong>Meja nomor {{ session('nomor_meja') }}</strong> | <a href="/keranjang">&larr; Kembali ke keranjang</a></p>

    @if ($errors->any())
        <div class="error">
            @foreach ($errors->all() as $e) {{ $e }}<br> @endforeach
        </div>
    @endif

    <table>
        <tr><th>Menu</th><th>Jumlah</th><th>Subtotal</th></tr>
        @foreach ($keranjang as $item)
            <tr>
                <td>
                    {{ $item['nama'] }}
                    @if (!empty($item['varian'])) <br><small>{{ collect($item['varian'])->pluck('nama')->implode(', ') }}</small> @endif
                    @if ($item['catatan']) <br><small>Catatan: {{ $item['catatan'] }}</small> @endif
                </td>
                <td>{{ $item['jumlah'] }}</td>
                <td>Rp{{ number_format($item['harga'] * $item['jumlah'], 0, ',', '.') }}</td>
            </tr>
        @endforeach
    </table>
    <h3>Total: Rp{{ number_format($total, 0, ',', '.') }}</h3>

    <form method="POST" action="/checkout">
        @csrf
        <label for="nama_pemesan">Nama pemesan</label>
        <input type="text" id="nama_pemesan" name="nama_pemesan" value="{{ old('nama_pemesan') }}" maxlength="100">

        <label>Metode pembayaran</label>
        <label style="margin:4px 0"><input type="radio" name="metode_bayar" value="tunai" {{ old('metode_bayar', 'tunai') == 'tunai' ? 'checked' : '' }}> Bayar tunai di kasir</label>
        <label style="margin:4px 0"><input type="radio" name="metode_bayar" value="online" {{ old('metode_bayar') == 'online' ? 'checked' : '' }}> Bayar online (QRIS, e-wallet)</label>

        <button type="submit">Kirim Pesanan</button>
    </form>
</body>
</html>