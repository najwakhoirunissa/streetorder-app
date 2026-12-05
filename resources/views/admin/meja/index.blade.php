@extends('admin.layout')
@section('judul', 'Meja dan QR Code')

@section('isi')
    <h1>Meja dan QR Code</h1>

    <form method="POST" action="/admin/meja" style="margin-bottom:16px">
        @csrf
        <input type="text" name="nomor_meja" placeholder="Nomor meja baru" maxlength="10" style="width:180px">
        <button type="submit">+ Tambah Meja</button>
        <a href="/admin/meja/cetak" target="_blank"><button type="button">Cetak semua QR</button></a>
    </form>

    <p><small>Alamat di dalam QR Code mengikuti alamat yang kamu pakai untuk membuka halaman ini.
    Untuk QR yang bisa discan HP, buka halaman admin lewat alamat IP laptop atau domain hosting, bukan 127.0.0.1.</small></p>

    <table>
        <tr><th>QR Code</th><th>Meja</th><th>Alamat tujuan</th><th>Aksi</th></tr>
        @forelse ($daftar as $m)
            <tr>
                <td style="width:130px">{!! $m->qr !!}</td>
                <td><strong>{{ $m->nomor_meja }}</strong></td>
                <td><small><a href="{{ $m->url }}" target="_blank">{{ $m->url }}</a></small></td>
                <td>
                    <a href="/admin/meja/{{ $m->id_meja }}/unduh"><button type="button">Unduh SVG</button></a>
                    <form class="inline" method="POST" action="/admin/meja/{{ $m->id_meja }}/token"
                          onsubmit="return confirm('QR lama meja ini tidak akan berlaku lagi. Lanjut?')">
                        @csrf
                        <button type="submit">Ganti token</button>
                    </form>
                    <form class="inline" method="POST" action="/admin/meja/{{ $m->id_meja }}/hapus"
                          onsubmit="return confirm('Hapus meja {{ $m->nomor_meja }}?')">
                        @csrf
                        <button type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Belum ada meja.</td></tr>
        @endforelse
    </table>
@endsection