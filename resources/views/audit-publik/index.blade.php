@extends('layouts.public')

@section('title', 'Transparansi Logistik')
@section('body-class', 'rl-audit-page')

@section('content')
    <section class="rl-audit-hero">
        <div class="rl-audit-hero-copy">
            <a href="{{ route('home') }}" class="rl-audit-back">← Kembali ke Beranda</a>
            <span class="rl-audit-eyebrow">KETERBUKAAN INFORMASI PUBLIK</span>
            <h1>Transparansi <em>Logistik</em></h1>
            <p>Pantau ketersediaan bantuan di Posko dan lihat riwayat distribusi yang dipublikasikan.</p>
        </div>
        <div class="rl-audit-hero-mark" aria-hidden="true">RL</div>
    </section>

    <section class="rl-audit-section">
        <div class="rl-audit-section-heading">
            <div>
                <span class="rl-audit-kicker">KONDISI TERKINI</span>
                <h2>Ringkasan stok Posko</h2>
                <p>Informasi di bawah berasal dari pencatatan stok masing-masing Posko.</p>
            </div>
        </div>

        <div class="rl-audit-stats">
            <article class="rl-audit-stat">
                <span>Posko dengan data stok</span>
                <strong>{{ number_format($ringkasanStok['posko']) }}</strong>
            </article>
            <article class="rl-audit-stat">
                <span>Catatan jenis barang</span>
                <strong>{{ number_format($ringkasanStok['jenis_barang']) }}</strong>
            </article>
            <article class="rl-audit-stat is-danger">
                <span>Stok kritis</span>
                <strong>{{ number_format($ringkasanStok['kritis']) }}</strong>
            </article>
            <article class="rl-audit-stat is-warning">
                <span>Stok menipis</span>
                <strong>{{ number_format($ringkasanStok['menipis']) }}</strong>
            </article>
        </div>

        <div class="rl-audit-posko-grid">
            @forelse ($stokPublik as $stokPosko)
                @php
                    $posko = $stokPosko->first()->posko;
                    $kritis = $stokPosko->where('status_stok', 'kritis')->count();
                    $menipis = $stokPosko->where('status_stok', 'menipis')->count();
                @endphp
                <article class="rl-audit-posko-card">
                    <div class="rl-audit-posko-head">
                        <div>
                            <span class="rl-audit-kicker">{{ $posko->kecamatan }}</span>
                            <h3>{{ $posko->nama_posko }}</h3>
                        </div>
                        <span class="rl-audit-stock-count">{{ $stokPosko->count() }} jenis barang</span>
                    </div>
                    <div class="rl-audit-stock-summary">
                        <span class="is-danger">{{ $kritis }} kritis</span>
                        <span class="is-warning">{{ $menipis }} menipis</span>
                        <span class="is-safe">{{ $stokPosko->where('status_stok', 'aman')->count() }} aman</span>
                    </div>
                    <div class="rl-audit-stock-list">
                        @foreach ($stokPosko->sortBy('item.nama_barang') as $stok)
                            @php
                                $statusLabel = ['aman' => 'Aman', 'menipis' => 'Menipis', 'kritis' => 'Kritis'][$stok->status_stok] ?? ucfirst($stok->status_stok);
                            @endphp
                            <div class="rl-audit-stock-row">
                                <div class="rl-audit-stock-name">
                                    <strong>{{ $stok->item?->nama_barang ?? 'Barang tidak diketahui' }}</strong>
                                    <small>{{ $stok->item?->kategori?->nama_kategori ?? 'Kategori belum diatur' }}</small>
                                </div>
                                <div class="rl-audit-stock-value">
                                    <strong>{{ number_format($stok->jumlah_tersedia) }} {{ $stok->item?->satuan }}</strong>
                                    <span class="rl-audit-stock-badge is-{{ $stok->status_stok }}">{{ $statusLabel }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="rl-audit-updated">Pembaruan terakhir mengikuti catatan stok Posko.</p>
                </article>
            @empty
                <div class="rl-audit-empty">Belum ada data stok Posko yang dapat ditampilkan.</div>
            @endforelse
        </div>
    </section>

    <section class="rl-audit-section rl-audit-history">
        <div class="rl-audit-section-heading">
            <div>
                <span class="rl-audit-kicker">CATATAN TERBUKA</span>
                <h2>Riwayat distribusi bantuan</h2>
                <p>Hanya transaksi yang ditandai untuk publikasi yang ditampilkan di sini.</p>
            </div>
            <div class="rl-audit-history-total">{{ number_format($ringkasan['transaksi']) }} transaksi</div>
        </div>

        <div class="rl-audit-flow-stats">
            <article><span>Barang masuk</span><strong>{{ number_format($ringkasan['masuk']) }}</strong></article>
            <article><span>Barang keluar</span><strong>{{ number_format($ringkasan['keluar']) }}</strong></article>
        </div>

        <form method="GET" action="{{ route('audit-publik.index') }}" class="rl-audit-filters">
            <select name="posko" aria-label="Filter Posko">
                <option value="">Semua Posko</option>
                @foreach ($daftarPosko as $posko)
                    <option value="{{ $posko->id }}" @selected(($filters['posko'] ?? '') == $posko->id)>{{ $posko->nama_posko }}</option>
                @endforeach
            </select>
            <select name="jenis" aria-label="Jenis transaksi">
                <option value="">Semua transaksi</option>
                <option value="masuk" @selected(($filters['jenis'] ?? '') === 'masuk')>Barang masuk</option>
                <option value="keluar" @selected(($filters['jenis'] ?? '') === 'keluar')>Barang keluar</option>
            </select>
            <input type="date" name="tanggal_mulai" value="{{ $filters['tanggal_mulai'] ?? '' }}" aria-label="Tanggal mulai">
            <input type="date" name="tanggal_akhir" value="{{ $filters['tanggal_akhir'] ?? '' }}" aria-label="Tanggal akhir">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama barang..." aria-label="Cari barang">
            <div class="rl-audit-filter-actions">
                <button type="submit" class="rl-audit-button">Terapkan</button>
                <a href="{{ route('audit-publik.index') }}" class="rl-audit-reset">Reset</a>
            </div>
        </form>

        <div class="rl-audit-table-wrap">
            <table class="rl-audit-table">
                <thead>
                    <tr><th>Kode transaksi</th><th>Posko</th><th>Barang</th><th>Jenis</th><th>Jumlah</th><th>Tanggal</th></tr>
                </thead>
                <tbody>
                    @forelse ($transaksi as $trx)
                        <tr>
                            <td data-label="Kode transaksi"><span class="rl-audit-code">{{ $trx->kode_transaksi }}</span></td>
                            <td data-label="Posko">{{ $trx->posko?->nama_posko }}</td>
                            <td data-label="Barang">{{ $trx->item?->nama_barang }} <small>{{ $trx->item?->kode_barang }}</small></td>
                            <td data-label="Jenis"><span class="rl-audit-stock-badge {{ $trx->jenis_transaksi === 'masuk' ? 'is-aman' : 'is-menipis' }}">{{ $trx->jenis_transaksi === 'masuk' ? 'Barang masuk' : 'Barang keluar' }}</span></td>
                            <td data-label="Jumlah"><strong>{{ number_format($trx->jumlah) }} {{ $trx->item?->satuan }}</strong></td>
                            <td data-label="Tanggal">{{ $trx->tanggal_transaksi?->format('d-m-Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="rl-audit-empty-cell">Belum ada transaksi publik untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="rl-audit-pagination">{{ $transaksi->links() }}</div>
        <p class="rl-audit-privacy-note">Data pribadi, catatan internal, identitas pencatat, dan foto bukti tidak ditampilkan.</p>
    </section>
@endsection
