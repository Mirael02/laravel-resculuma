<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class RekapitulasiPoskoExport implements Export, WithMultipleSheets
{
    public function __construct(
        private readonly int $idPosko,
        private readonly ?string $tanggalMulai,
        private readonly ?string $tanggalAkhir
    ) {}

    public function sheets(): array
    {
        return [
            new StokLogistikSheet($this->idPosko),
            new TransaksiLogistikSheet($this->idPosko, $this->tanggalMulai, $this->tanggalAkhir),
            new RingkasanPengungsiSheet($this->idPosko, $this->tanggalMulai, $this->tanggalAkhir),
        ];
    }
}
