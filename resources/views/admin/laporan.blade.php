@extends('admin.layout')
@section('judul', 'Laporan Penjualan')

@section('isi')
    <h1>Laporan Penjualan</h1>

    <form method="GET" action="/admin/laporan" style="margin-bottom:16px">
        Dari <input type="date" name="dari" value="{{ $dari }}">
        sampai <input type="date" name="sampai" value="{{ $sampai }}">
        <button type="submit">Tampilkan</button>
    </form>

    <p><small>Hanya menghitung pesanan yang sudah lunas dan tidak dibatalkan.</small></p>

    <table>
        <tr><th>Jumlah pesanan</th><th>Total pendapatan</th></tr>
        <tr>
            <td><strong>{{ $ringkasan->jumlah_pesanan }}</strong></td>
            <td><strong>Rp{{ number_format($ringkasan->pendapatan, 0, ',', '.') }}</strong></td>
        </tr>
    </table>

    <h2>Per hari</h2>
    <table>
        <tr><th>Tanggal</th><th>Jumlah pesanan</th><th>Pendapatan</th></tr>
        @forelse ($harian as $h)
            <tr>
                <td>{{ \Carbon\Carbon::parse($h->tanggal)->format('d-m-Y') }}</td>
                <td>{{ $h->jumlah_pesanan }}</td>
                <td>Rp{{ number_format($h->pendapatan, 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="3">Tidak ada data pada rentang ini.</td></tr>
        @endforelse
    </table>

    <h2>Per metode bayar</h2>
    <table>
        <tr><th>Metode</th><th>Jumlah pesanan</th><th>Pendapatan</th></tr>
        @forelse ($perMetode as $p)
            <tr>
                <td>{{ ucfirst($p->metode_bayar) }}</td>
                <td>{{ $p->jumlah_pesanan }}</td>
                <td>Rp{{ number_format($p->pendapatan, 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="3">Tidak ada data.</td></tr>
        @endforelse
    </table>

    <h2>Menu terlaris (10 teratas)</h2>
    <table>
        <tr><th>Menu</th><th>Terjual</th><th>Pendapatan</th></tr>
        @forelse ($terlaris as $t)
            <tr>
                <td>{{ $t->nama_menu }}</td>
                <td>{{ $t->terjual }}</td>
                <td>Rp{{ number_format($t->pendapatan, 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="3">Tidak ada data.</td></tr>
        @endforelse
    </table>
@endsection