<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul') - Admin StreetOrder</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 960px; margin: 0 auto; padding: 16px; }
        nav { display: flex; gap: 16px; align-items: center; padding-bottom: 12px; border-bottom: 2px solid #333; margin-bottom: 16px; }
        nav .kanan { margin-left: auto; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; vertical-align: middle; }
        .pesan { background: #e6f7e6; padding: 8px; margin: 8px 0; }
        .error { background: #fde8e8; padding: 8px; margin: 8px 0; }
        .badge { padding: 2px 8px; border-radius: 4px; background: #dfd; }
        .badge.habis { background: #fdd; }
        label { display: block; margin: 12px 0 4px; }
        input[type=text], input[type=number], select, textarea { width: 100%; padding: 8px; box-sizing: border-box; }
        button { padding: 6px 12px; cursor: pointer; }
        form.inline { display: inline-block; margin: 2px; }
        img.thumb { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; }
    </style>
</head>
<body>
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