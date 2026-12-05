@extends('admin.layout')
@section('judul', 'Kelola Menu')

@section('isi')
    <h1>Kelola Menu</h1>
    <p><a href="/admin/menu/buat"><button type="button">+ Tambah Menu</button></a></p>

    @foreach ($kategori as $k)
        <h2>{{ $k->nama_kategori }}</h2>
        <table>
            <tr><th>Foto</th><th>Nama</th><th>Harga</th><th>Status</th><th>Aksi</th></tr>
            @forelse ($k->menu as $m)
                <tr>
                    <td>
                        @if ($m->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($m->foto))
                            <img class="thumb" src="{{ asset('storage/' . $m->foto) }}" alt="{{ $m->nama_menu }}">
                        @else
                            <small>(belum ada foto)</small>
                        @endif
                    </td>
                    <td>{{ $m->nama_menu }}</td>
                    <td>Rp{{ number_format($m->harga, 0, ',', '.') }}</td>
                    <td><span class="badge {{ $m->status_menu == 'habis' ? 'habis' : '' }}">{{ $m->status_menu }}</span></td>
                    <td>
                        <a href="/admin/menu/{{ $m->id_menu }}/ubah"><button type="button">Ubah</button></a>
                        <a href="/admin/menu/{{ $m->id_menu }}/varian"><button type="button">Varian ({{ $m->varian->count() }})</button></a>
                        <form class="inline" method="POST" action="/admin/menu/{{ $m->id_menu }}/status">
                            @csrf
                            <button type="submit">{{ $m->status_menu == 'tersedia' ? 'Tandai Habis' : 'Tandai Tersedia' }}</button>
                        </form>
                        <form class="inline" method="POST" action="/admin/menu/{{ $m->id_menu }}/hapus"
                              onsubmit="return confirm('Hapus menu {{ $m->nama_menu }}?')">
                            @csrf
                            <button type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada menu di kategori ini.</td></tr>
            @endforelse
        </table>
    @endforeach
@endsection