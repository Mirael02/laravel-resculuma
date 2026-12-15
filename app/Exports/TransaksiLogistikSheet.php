<?php

namespace App\\Exports;

use App\\Models\\LogistikTransaction;
use Illuminate\\Support\\Collection;
use Maatwebsite\\Excel\\Concerns\\FromCollection;
use Maatwebsite\\Excel\\Concerns\\WithHeadings;
use Maatwebsite\\Excel\\Concerns\\WithTitle;

class TransaksiLogistikSheet implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(
        private readonly int $idPosko,
        private readonly ?string $tanggalMulai,
        private readonly ?string $tanggalAkhir
    ) {}

    public function collection(): Collection
    {
        return LogistikTransaction::query()
            ->with('item')
            ->where('id_posko', $this->idPosko)
            ->when($this->tanggalMulai, fn ($query) => $query->whereDate('tanggal_transaksi', '>=', $this->tanggalMulai))
            ->when($this->tanggalAkhir, fn ($query) => $query->whereDate('tanggal_transaksi', '<=', $this->tanggalAkhir))
            ->orderBy('tanggal_transaksi')
            ->get()
            ->map(fn ($trx) => [
                $trx->kode_transaksi,
                $trx->tanggal_transaksi?->format('Y-m-d H:i:s'),
                $trx->item?->kode_barang,
                $trx->item?->nama_barang,
                $trx->jenis_transaksi,
                $trx->jumlah,
                $trx->item?->satuan,
                $trx->sumber_atau_tujuan,
            ]);
    }

    public function headings(): array
    {
        return ['Kode Transaksi', 'Tanggal', 'Kode Barang', 'Nama Barang', 'Jenis', 'Jumlah', 'Satuan', 'Sumber/Tujuan'];
    }

    public function title(): string
    {
        return 'Transaksi Logistik';
    }
}
