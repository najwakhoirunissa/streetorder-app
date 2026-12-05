<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Kasir - StreetOrder</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 0 auto; padding: 16px; }
        .atas { display: flex; justify-content: space-between; align-items: center; }
        .kartu { border: 1px solid #ccc; padding: 12px; margin: 12px 0; border-radius: 6px; }
        .kartu h3 { margin: 0 0 6px; }
        .status { display: inline-block; background: #eef; padding: 2px 8px; border-radius: 4px; }
        .aksi form { display: inline-block; margin: 4px 4px 0 0; }
        .aksi input[type=text] { padding: 6px; width: 180px; }
        button { padding: 6px 12px; cursor: pointer; }
        .error { background: #fde8e8; padding: 8px; margin: 8px 0; }
    </style>
</head>
<body>
    <div class="atas">
        <h1>Dashboard Kasir</h1>
        <form method="POST" action="/logout">
            @csrf
            <span>{{ session('akun_username') }} ({{ session('akun_peran') }})</span>
            <button type="submit">Logout</button>
        </form>
    </div>

    @if ($errors->any())
        <div class="error">
            @foreach ($errors->all() as $e) {{ $e }}<br> @endforeach
        </div>
    @endif

        <p>Daftar diperbarui otomatis setiap 5 detik. | <a href="/kasir/riwayat">Riwayat hari ini</a>
       @if (session('akun_peran') == 'admin') | <a href="/admin/menu">Panel Admin</a> @endif</p>

    <div id="daftar">
        @include('kasir._daftar')
    </div>

    <script>
        setInterval(function () {
            // Jangan refresh saat kasir sedang mengetik alasan pembatalan
            if (document.activeElement && document.activeElement.tagName === 'INPUT') return;

            fetch('/kasir/daftar')
                .then(function (r) { return r.text(); })
                .then(function (html) { document.getElementById('daftar').innerHTML = html; });
        }, 5000);
    </script>
</body>
</html>