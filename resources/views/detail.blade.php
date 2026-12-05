<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $menu->nama_menu }} - Coffee Street</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 16px; }
        fieldset { margin: 12px 0; padding: 10px 14px; }
        legend { font-weight: bold; text-transform: capitalize; }
        label { display: block; margin: 6px 0; }
        .error { background: #fde8e8; padding: 8px; margin: 8px 0; }
        button { padding: 10px 16px; }
    </style>
</head>
<body>
    <p><a href="/meja/{{ session('token_qr') }}">&larr; Kembali ke menu</a> | <strong>Meja nomor {{ session('nomor_meja') }}</strong></p>

    <h1>{{ $menu->nama_menu }}</h1>
    @if ($menu->deskripsi) <p>{{ $menu->deskripsi }}</p> @endif
    <p>Harga dasar: <strong>Rp{{ number_format($menu->harga, 0, ',', '.') }}</strong></p>

    @if ($errors->any())
        <div class="error">
            @foreach ($errors->all() as $e) {{ $e }}<br> @endforeach
        </div>
    @endif

    <form method="POST" action="/keranjang/tambah/{{ $menu->id_menu }}">
        @csrf

        @foreach (['ukuran', 'suhu', 'gula', 'es', 'tambahan'] as $jenis)
            @if (isset($kelompok[$jenis]))
                <fieldset>
                    <legend>{{ $jenis == 'tambahan' ? 'Tambahan (boleh lebih dari satu)' : $jenis }}</legend>

                    @foreach ($kelompok[$jenis] as $i => $v)
                        <label>
                            @if ($jenis == 'tambahan')
                                <input type="checkbox" name="varian[tambahan][]" value="{{ $v->id_varian }}" data-tambah="{{ (int) $v->harga_tambahan }}">
                            @else
                                <input type="radio" name="varian[{{ $jenis }}]" value="{{ $v->id_varian }}" data-tambah="{{ (int) $v->harga_tambahan }}" {{ $i == 0 ? 'checked' : '' }}>
                            @endif
                            {{ $v->nama_varian }}
                            @if ($v->harga_tambahan > 0) (+Rp{{ number_format($v->harga_tambahan, 0, ',', '.') }}) @endif
                        </label>
                    @endforeach
                </fieldset>
            @endif
        @endforeach

        <h3>Harga: <span id="harga-total">Rp{{ number_format($menu->harga, 0, ',', '.') }}</span></h3>
        <button type="submit">Tambah ke Keranjang</button>
    </form>

    <script>
        // Hitung harga langsung saat pelanggan memilih varian
        var dasar = {{ (int) $menu->harga }};
        function hitung() {
            var total = dasar;
            document.querySelectorAll('input[data-tambah]:checked').forEach(function (el) {
                total += parseInt(el.getAttribute('data-tambah'));
            });
            document.getElementById('harga-total').textContent = 'Rp' + total.toLocaleString('id-ID');
        }
        document.querySelectorAll('input[data-tambah]').forEach(function (el) {
            el.addEventListener('change', hitung);
        });
        hitung();
    </script>
</body>
</html>