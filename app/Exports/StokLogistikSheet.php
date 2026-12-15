<?php

namespace App\\Exports;

use App\\Models\\PoskoStock;
use Illuminate\\Support\\Collection;
use Maatwebsite\\Excel\\Concerns\\FromCollection;
use Maatwebsite\\Excel\\Concerns\\WithHeadings;
use Maatwebsite\\Excel\\Concerns\\WithTitle;

class StokLogistikSheet implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(private readonly int $idPosko) {}

    public function collection(): Collection
    {
        return PoskoStock::query()
            ->with('item.kategori')
            ->where('id_posko', $this->idPosko)
            ->orderBy('id_item_logistik')
            ->get()
            ->map(fn ($stok) => [
                $stok->item?->kode_barang,
                $stok->item?->nama_barang,
                $stok->item?->kategori?->nama_kategori,
                $stok->jumlah_tersedia,
                $stok->item?->satuan,
                $stok->ambang_batas_kritis,
                $stok->status_stok,
                $stok->updated_at?->format('Y-m-d H:i:s'),
            ]);
    }

    public function headings(): array
    {
        return ['Kode Barang', 'Nama Barang', 'Kategori', 'Stok Tersedia', 'Satuan', 'Ambang Kritis', 'Status Stok', 'Pembaruan Terakhir'];
    }

    public function title(): string
    {
        return 'Persediaan';
    }
}
