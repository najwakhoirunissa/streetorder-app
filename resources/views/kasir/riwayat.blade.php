<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Riwayat Hari Ini - StreetOrder</title>
        <link rel="stylesheet" href="/css/streetorder.css">
</head>
<body class="lebar">
    <h1>Riwayat Pesanan Hari Ini</h1>
    <p><a href="/kasir">&larr; Kembali ke dashboard</a></p>

    <table>
        <tr><th>Jam</th><th>No. Pesanan</th><th>Meja</th><th>Nama</th><th>Status</th><th>Bayar</th><th>Total</th><th>Struk</th></tr>
        @forelse ($daftar as $p)
            <tr>
                <td>{{ \Carbon\Carbon::parse($p->waktu_pesan)->format('H:i') }}</td>
                <td>{{ $p->nomor_pesanan }}</td>
                <td>{{ $p->meja->nomor_meja }}</td>
                <td>{{ $p->nama_pemesan }}</td>
                <td>{{ $label[$p->status_pesanan] }}</td>
                <td>{{ $p->pembayaran->metode_bayar }} / {{ $p->pembayaran->status_bayar }}</td>
                <td>Rp{{ number_format($p->detail->sum('subtotal'), 0, ',', '.') }}</td>
                <td><a href="/kasir/pesanan/{{ $p->id_pesanan }}/struk" target="_blank"><button type="button">Struk</button></a></td>
            </tr>
        @empty
            <tr><td colspan="8">Belum ada pesanan hari ini.</td></tr>
        @endforelse
    </table>
</body>
</html>