<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - StreetOrder</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 360px; margin: 60px auto; padding: 16px; }
        label { display: block; margin: 12px 0 4px; }
        input { width: 100%; padding: 8px; box-sizing: border-box; }
        button { padding: 10px 16px; margin-top: 16px; }
        .error { background: #fde8e8; padding: 8px; margin: 8px 0; }
    </style>
</head>
<body>
    <h1>Login Staf</h1>
    <p>Khusus kasir dan admin Coffee Street.</p>

    @if ($errors->any())
        <div class="error">
            @foreach ($errors->all() as $e) {{ $e }}<br> @endforeach
        </div>
    @endif

    <form method="POST" action="/login">
        @csrf
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="{{ old('username') }}" autocomplete="username">

        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password">

        <button type="submit">Masuk</button>
    </form>
</body>
</html>