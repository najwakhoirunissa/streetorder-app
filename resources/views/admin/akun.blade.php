@extends('admin.layout')
@section('judul', 'Akun Kasir')

@section('isi')
    <h1>Akun Kasir</h1>

    <h2>Tambah akun kasir</h2>
    <form method="POST" action="/admin/akun" style="margin-bottom:8px">
        @csrf
        <input type="text" name="username" placeholder="Username (huruf kecil/angka)" maxlength="50" value="{{ old('username') }}" style="width:240px" autocomplete="off">
        <input type="password" name="password" placeholder="Password" style="width:200px" autocomplete="new-password">
        <button type="submit">+ Tambah</button>
    </form>
    <p><small>Password minimal 8 karakter, berisi huruf, angka, dan karakter khusus.</small></p>

    <h2>Daftar akun</h2>
    <table>
        <tr><th>Username</th><th>Status</th><th>Reset password</th><th>Aksi</th></tr>
        @forelse ($akun as $a)
            <tr>
                <td>{{ $a->username }}</td>
                <td><span class="badge {{ $a->status_aktif ? '' : 'habis' }}">{{ $a->status_aktif ? 'aktif' : 'nonaktif' }}</span></td>
                <td>
                    <form class="inline" method="POST" action="/admin/akun/{{ $a->id_akun }}/password">
                        @csrf
                        <input type="password" name="password" placeholder="Password baru" style="width:160px" autocomplete="new-password">
                        <button type="submit">Reset</button>
                    </form>
                </td>
                <td>
                    <form class="inline" method="POST" action="/admin/akun/{{ $a->id_akun }}/status"
                          onsubmit="return confirm('{{ $a->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $a->username }}?')">
                        @csrf
                        <button type="submit">{{ $a->status_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Belum ada akun kasir.</td></tr>
        @endforelse
    </table>
@endsection