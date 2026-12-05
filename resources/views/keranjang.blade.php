<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Keranjang - Coffee Street</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 700px; margin: 0 auto; padding: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; vertical-align: top; }
        .error { background: #fde8e8; padding: 8px; margin: 8px 0; }
        button { padding: 6px 12px; }
    </style>
</head>
<body>
    <h1>Keranjang</h1>
    <p>
        @if (session('nomor_meja')) <strong>Meja nomor {{ session('nomor_meja') }}</strong> | @endif
        <a href="{{ session('token_qr') ? '/meja/' . session('token_qr') : '/' }}">&larr; Kembali ke menu</a>
    </p>

    @if ($errors->any())
        <div class="error">
            @foreach ($errors->all() as $e) {{ $e }}<br> @endforeach
        </div>
    @endif

    @if (count($keranjang) == 0)
        <p>Keranjang masih kosong.</p>
    @else
        <table>
            <tr>
                <th>Menu</th>
                <th>Harga</th>
                <th>Jumlah dan catatan</th>
                <th>Subtotal</th>
                <th>Hapus</th>
            </tr>
            @foreach ($keranjang as $id => $item)
                <tr>
                    <td>{{ $item['nama'] }}@if (!empty($item['varian'])) <br><small>{{ collect($item['varian'])->pluck('nama')->implode(', ') }}</small> @endif</td>
                    <td>Rp{{ number_format($item['harga'], 0, ',', '.') }}</td>
                    <td>
                        <form method="POST" action="/keranjang/ubah/{{ $id }}">
                            @csrf
                            <input type="number" name="jumlah" value="{{ $item['jumlah'] }}" min="1" style="width:60px">
                            <input type="text" name="catatan" value="{{ $item['catatan'] }}" maxlength="100" placeholder="Catatan (maks 100)">
                            <button type="submit">Simpan</button>
                        </form>
                    </td>
                    <td>Rp{{ number_format($item['harga'] * $item['jumlah'], 0, ',', '.') }}</td>
                    <td>
                        <form method="POST" action="/keranjang/hapus/{{ $id }}">
                            @csrf
                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>

        <h3>Total: Rp{{ number_format($total, 0, ',', '.') }}</h3>
        <a href="/checkout"><button type="button">Lanjut ke Checkout</button></a>
    @endif
</body>
</html>