@forelse ($daftar as $p)
    <div class="kartu">
        <h3>{{ $p->nomor_pesanan }} - Meja {{ $p->meja->nomor_meja }}</h3>
        <p>
            Atas nama <strong>{{ $p->nama_pemesan }}</strong> | {{ \Carbon\Carbon::parse($p->waktu_pesan)->format('H:i') }}<br>
            Status: <span class="status">{{ $label[$p->status_pesanan] }}</span> |
            Bayar {{ $p->pembayaran->metode_bayar }}: <strong>{{ $p->pembayaran->status_bayar }}</strong>
        </p>

        <ul>
            @foreach ($p->detail as $d)
                <li>
                    {{ $d->jumlah }}x {{ $d->menu->nama_menu }}
                    @if ($d->varian->count()) <small>[{{ $d->varian->pluck('nama_varian')->implode(', ') }}]</small> @endif
                    @if ($d->catatan) <em>(catatan: {{ $d->catatan }})</em> @endif
                </li>
            @endforeach
        </ul>
        <p><strong>Total: Rp{{ number_format($p->detail->sum('subtotal'), 0, ',', '.') }}</strong></p>

        <div class="aksi">
                        <a href="/kasir/pesanan/{{ $p->id_pesanan }}/struk" target="_blank"><button type="button">Cetak Struk</button></a>
            @if ($p->status_pesanan == 'menunggu_pembayaran')
                @if ($p->pembayaran->metode_bayar == 'tunai')
                    <form method="POST" action="/kasir/pesanan/{{ $p->id_pesanan }}/lunas">
                        @csrf
                        <button type="submit">Terima Pembayaran Tunai (Lunas)</button>
                    </form>
                @endif
            @elseif ($p->status_pesanan == 'menunggu')
                <form method="POST" action="/kasir/pesanan/{{ $p->id_pesanan }}/status">
                    @csrf <input type="hidden" name="status" value="diproses">
                    <button type="submit">Proses</button>
                </form>
            @elseif ($p->status_pesanan == 'diproses')
                <form method="POST" action="/kasir/pesanan/{{ $p->id_pesanan }}/status">
                    @csrf <input type="hidden" name="status" value="siap">
                    <button type="submit">Tandai Siap</button>
                </form>
            @elseif ($p->status_pesanan == 'siap')
                <form method="POST" action="/kasir/pesanan/{{ $p->id_pesanan }}/status">
                    @csrf <input type="hidden" name="status" value="selesai">
                    <button type="submit">Tandai Selesai</button>
                </form>
            @endif

            <form method="POST" action="/kasir/pesanan/{{ $p->id_pesanan }}/batal">
                @csrf
                <input type="text" name="alasan" placeholder="Alasan batal" maxlength="255" required>
                <button type="submit">Batalkan</button>
            </form>
        </div>
    </div>
@empty
    <p>Belum ada pesanan aktif.</p>
@endforelse