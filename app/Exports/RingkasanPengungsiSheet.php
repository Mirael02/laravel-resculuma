<?php

namespace App\\Exports;

use App\\Models\\Pengungsi;
use Illuminate\\Support\\Collection;
use Illuminate\\Support\\Facades\\DB;
use Maatwebsite\\Excel\\Concerns\\FromCollection;
use Maatwebsite\\Excel\\Concerns\\WithHeadings;
use Maatwebsite\\Excel\\Concerns\\WithTitle;

class RingkasanPengungsiSheet implements FromCollection, WithHeadings, WithTitle
{
    public function __construct(
        private readonly int $idPosko,
        private readonly ?string $tanggalMulai,
        private readonly ?string $tanggalAkhir
    ) {}

    public function collection(): Collection
    {
        $pengungsi = Pengungsi::query()
            ->where('id_posko', $this->idPosko)
            ->when($this->tanggalMulai, fn ($query) => $query->whereDate('tanggal_masuk', '>=', $this->tanggalMulai))
            ->when($this->tanggalAkhir, fn ($query) => $query->whereDate('tanggal_masuk', '<=', $this->tanggalAkhir))
            ->get(['jenis_kelamin', 'usia', 'status_pengungsi']);

        $rows = collect();
        foreach (['terdaftar', 'pindah_posko', 'kembali', 'selesai'] as $status) {
            foreach (['laki_laki', 'perempuan'] as $gender) {
                $rows->push([
                    $status,
                    $gender,
                    $pengungsi->where('status_pengungsi', $status)->where('jenis_kelamin', $gender)->count(),
                ]);
            }
        }

        $rows->push(['TOTAL', '-', $pengungsi->count()]);
        $kategori = DB::table('pengungsi_kelompok_rentan')
            ->join('pengungsi', 'pengungsi.id', '=', 'pengungsi_kelompok_rentan.pengungsi_id')
            ->where('pengungsi.id_posko', $this->idPosko)
            ->when($this->tanggalMulai, fn ($query) => $query->whereDate('pengungsi.tanggal_masuk', '>=', $this->tanggalMulai))
            ->when($this->tanggalAkhir, fn ($query) => $query->whereDate('pengungsi.tanggal_masuk', '<=', $this->tanggalAkhir))
            ->select('pengungsi_kelompok_rentan.kategori', DB::raw('COUNT(*) as total'))
            ->groupBy('pengungsi_kelompok_rentan.kategori')
            ->orderBy('pengungsi_kelompok_rentan.kategori')
            ->get();

        foreach ($kategori as $row) {
            $rows->push(['Kelompok: '.$row->kategori, '-', (int) $row->total]);
        }

        return $rows;
    }

    public function headings(): array
    {
        return ['Status / Kelompok', 'Jenis Kelamin', 'Jumlah Orang'];
    }

    public function title(): string
    {
        return 'Ringkasan Pengungsi';
    }
}
