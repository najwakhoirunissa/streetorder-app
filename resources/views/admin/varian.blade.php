@extends('admin.layout')
@section('judul', 'Varian ' . $menu->nama_menu)

@section('isi')
    <h1>Varian: {{ $menu->nama_menu }}</h1>
    <p><a href="/admin/menu">&larr; Kembali ke daftar menu</a></p>

    <h2>Tambah varian</h2>
    <form method="POST" action="/admin/menu/{{ $menu->id_menu }}/varian" style="margin-bottom:24px">
        @csrf
        <select name="jenis_varian" style="width:140px">
            @foreach ($jenis as $j) <option value="{{ $j }}">{{ ucfirst($j) }}</option> @endforeach
        </select>
        <input type="text" name="nama_varian" placeholder="Nama (mis. Large)" maxlength="50" style="width:200px">
        <input type="number" name="harga_tambahan" placeholder="Tambahan Rp" min="0" value="0" step="500" style="width:130px">
        <button type="submit">+ Tambah</button>
    </form>

        <h2>Daftar varian</h2>
    <table>
        <tr><th>Jenis</th><th>Nama</th><th>Tambahan harga (Rp)</th><th>Aksi</th></tr>
        @forelse ($menu->varian->sortBy('jenis_varian') as $v)
            <tr>
                <td>{{ ucfirst($v->jenis_varian) }}</td>
                <td><input type="text" form="ubah{{ $v->id_varian }}" name="nama_varian" value="{{ $v->nama_varian }}" maxlength="50"></td>
                <td><input type="number" form="ubah{{ $v->id_varian }}" name="harga_tambahan" value="{{ (int) $v->harga_tambahan }}" min="0" step="500"></td>
                <td>
                    <form id="ubah{{ $v->id_varian }}" class="inline" method="POST" action="/admin/menu/{{ $menu->id_menu }}/varian/{{ $v->id_varian }}">
                        @csrf
                        <button type="submit">Simpan</button>
                    </form>
                    <form class="inline" method="POST" action="/admin/menu/{{ $menu->id_menu }}/varian/{{ $v->id_varian }}/hapus"
                          onsubmit="return confirm('Hapus varian {{ $v->nama_varian }}?')">
                        @csrf
                        <button type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Menu ini belum punya varian, jadi pelanggan langsung klik Tambah.</td></tr>
        @endforelse
    </table>
@endsection