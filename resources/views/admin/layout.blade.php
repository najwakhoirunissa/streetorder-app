<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') - Admin StreetOrder</title>
        <link rel="stylesheet" href="/css/streetorder.css">
</head>
<body class="lebar">
    <nav>
        <strong>StreetOrder Admin</strong>
        <a href="/admin/menu">Menu</a>
        <a href="/admin/kategori">Kategori</a>
        <a href="/admin/meja">Meja &amp; QR</a>
        <a href="/admin/laporan">Laporan</a>
        <a href="/kasir">Dashboard Kasir</a>
        <form method="POST" action="/logout" class="kanan">
            @csrf
            {{ session('akun_username') }}
            <button type="submit">Logout</button>
        </form>
    </nav>

    @if (session('pesan')) <div class="pesan">{{ session('pesan') }}</div> @endif
    @if ($errors->any())
        <div class="error">@foreach ($errors->all() as $e) {{ $e }}<br> @endforeach</div>
    @endif

    @yield('isi')
</body>
</html>