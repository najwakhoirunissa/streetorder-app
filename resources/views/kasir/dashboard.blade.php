<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Kasir - StreetOrder</title>
        <link rel="stylesheet" href="/css/streetorder.css">
</head>
<body class="lebar">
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