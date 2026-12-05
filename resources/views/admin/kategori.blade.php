@extends('admin.layout')
@section('judul', 'Kelola Kategori')

@section('isi')
    <h1>Kelola Kategori</h1>

    <form method="POST" action="/admin/kategori" style="margin-bottom:16px">
        @csrf
        <input type="text" name="nama_kategori" placeholder="Nama kategori baru" maxlength="50" style="width:260px">
        <button type="submit">+ Tambah</button>
    </form>

    <table>
        <tr><th>Nama kategori</th><th>Jumlah menu</th><th>Aksi</th></tr>
        @foreach ($kategori as $k)
            <tr>
                <td>
                    <form class="inline" method="POST" action="/admin/kategori/{{ $k->id_kategori }}">
                        @csrf
                        <input type="text" name="nama_kategori" value="{{ $k->nama_kategori }}" maxlength="50">
                        <button type="submit">Simpan</button>
                    </form>
                </td>
                <td>{{ $k->menu_count }}</td>
                <td>
                    <form class="inline" method="POST" action="/admin/kategori/{{ $k->id_kategori }}/hapus"
                          onsubmit="return confirm('Hapus kategori {{ $k->nama_kategori }}?')">
                        @csrf
                        <button type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </table>
@endsection