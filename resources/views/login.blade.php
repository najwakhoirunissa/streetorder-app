<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - StreetOrder</title>
        <link rel="stylesheet" href="/css/streetorder.css">
</head>
<body class="lebar">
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