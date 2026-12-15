<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi RescuLuma</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #1f2937; font-size: 9px; }
        h1 { font-size: 18px; margin: 0 0 5px; }
        h2 { font-size: 12px; margin: 18px 0 7px; }
        p { margin: 3px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px; text-align: left; }
        th { background: #f1f5f9; }
        .muted { color: #64748b; }
    </style>
</head>
<body>
    <h1>Rekapitulasi Logistik dan Pengungsi</h1>
    <p><strong>RescuLuma</strong> — {{ $posko?->nama_posko ?? 'Posko' }}</p>
    <p class="muted">Dibuat {{ now()->format('d-m-Y H:i') }} | Periode:
        {{ $filters['tanggal_mulai'] ?? 'Semua tanggal' }} sampai {{ $filters['tanggal_akhir'] ?? 'Sekarang' }}</p>

    <h2>Persediaan Logistik</h2>
    <table>
        <thead><tr><th>Kode</th><th>Barang</th><th>Kategori</th><th>Jumlah</th><th>Satuan</th><th>Ambang Kritis</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($stok as $row)
            <tr><td>{{ $row->item?->kode_barang }}</td><td>{{ $row->item?->nama_barang }}</td><td>{{ $row->item?->kategori?->nama_kategori }}</td><td>{{ $row->jumlah_tersedia }}</td><td>{{ $row->item?->satuan }}</td><td>{{ $row->ambang_batas_kritis }}</td><td>{{ $row->status_stok }}</td></tr>
        @empty
            <tr><td colspan="7">Belum ada data persediaan.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Riwayat Transaksi Logistik</h2>
    <table>
        <thead><tr><th>Kode Transaksi</th><th>Tanggal</th><th>Barang</th><th>Jenis</th><th>Jumlah</th><th>Satuan</th><th>Sumber/Tujuan</th></tr></thead>
        <tbody>
        @forelse ($transaksi as $row)
            <tr><td>{{ $row->kode_transaksi }}</td><td>{{ $row->tanggal_transaksi?->format('d-m-Y H:i') }}</td><td>{{ $row->item?->nama_barang }}</td><td>{{ $row->jenis_transaksi }}</td><td>{{ $row->jumlah }}</td><td>{{ $row->item?->satuan }}</td><td>{{ $row->sumber_atau_tujuan }}</td></tr>
        @empty
            <tr><td colspan="7">Tidak ada transaksi pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Ringkasan Pengungsi</h2>
    <p>Total data dalam periode: <strong>{{ $totalPengungsi }} orang</strong></p>
    <table>
        <thead><tr><th>Status</th><th>Laki-laki</th><th>Perempuan</th><th>Total</th></tr></thead>
        <tbody>
        @foreach ($ringkasanPengungsi as $row)
            <tr><td>{{ ucfirst(str_replace('_', ' ', $row['status'])) }}</td><td>{{ $row['laki_laki'] }}</td><td>{{ $row['perempuan'] }}</td><td>{{ $row['total'] }}</td></tr>
        @endforeach
        </tbody>
    </table>
    <table>
        <thead><tr><th>Kelompok Rentan</th><th>Jumlah</th></tr></thead>
        <tbody>
        @forelse ($kelompokRentan as $row)
            <tr><td>{{ ucfirst(str_replace('_', ' ', $row->kategori)) }}</td><td>{{ $row->total }}</td></tr>
        @empty
            <tr><td colspan="2">Tidak ada data kategori.</td></tr>
        @endforelse
        </tbody>
    </table>
    <p class="muted">Laporan pengungsi ini berupa rekapitulasi agregat. NIK, nama, alamat, dan informasi kebutuhan khusus per individu tidak disertakan.</p>
</body>
</html>
