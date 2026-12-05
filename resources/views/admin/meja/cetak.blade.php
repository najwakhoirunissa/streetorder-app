<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak QR Code Meja</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 16px; }
        .grid { display: flex; flex-wrap: wrap; gap: 16px; }
        .kartu { width: 280px; border: 2px solid #333; padding: 12px; text-align: center; page-break-inside: avoid; }
        .kartu h2 { margin: 0 0 8px; }
        .kartu svg { width: 240px; height: 240px; }
        @media print { .tombol { display: none; } }
    </style>
</head>
<body>
    <div class="tombol">
        <button onclick="window.print()">Cetak</button>
        <a href="/admin/meja">&larr; Kembali</a>
    </div>

    <div class="grid">
        @foreach ($daftar as $m)
            <div class="kartu">
                <h2>Meja {{ $m->nomor_meja }}</h2>
                {!! $m->qr !!}
                <p>Scan untuk memesan<br><strong>Coffee Street</strong></p>
            </div>
        @endforeach
    </div>
</body>
</html>