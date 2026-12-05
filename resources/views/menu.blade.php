<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Menu Coffee Street</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 16px; }
        .item { display: flex; justify-content: space-between; align-items: center;
                padding: 8px 0; border-bottom: 1px solid #ddd; }
        .pesan { background: #e6f7e6; padding: 8px; margin: 8px 0; }
        .habis { color: #999; }
        button { padding: 6px 12px; }
    </style>
</head>
<body>
    <h1>Menu Coffee Street</h1>

    @if (session('nomor_meja'))
        <p>
            <strong>Meja nomor {{ session('nomor_meja') }}</strong> |
            <a href="/keranjang">Keranjang ({{ collect(session('keranjang', []))->sum('jumlah') }})</a>
        </p>
    @else
        <p class="habis">Scan QR Code di meja untuk mulai memesan.</p>
    @endif

    @if (session('pesan'))
        <div class="pesan">{{ session('pesan') }}</div>
    @endif

    @foreach ($kategori as $k)
        <h2>{{ $k->nama_kategori }}</h2>

        @foreach ($k->menu as $m)
            <div class="item">
                <div class="{{ $m->status_menu == 'habis' ? 'habis' : '' }}">
                    {{ $m->nama_menu }}<br>
                    Rp{{ number_format($m->harga, 0, ',', '.') }}
                    @if ($m->status_menu == 'habis') (Habis) @endif
                </div>

                @if ($m->status_menu == 'tersedia' && session('nomor_meja'))
                    @if ($m->varian->count())
                        <a href="/menu/{{ $m->id_menu }}"><button type="button">Pilih</button></a>
                    @else
                        <form method="POST" action="/keranjang/tambah/{{ $m->id_menu }}">
                            @csrf
                            <button type="submit">Tambah</button>
                        </form>
                    @endif
                @endif
            </div>
        @endforeach
    @endforeach
</body>
</html>