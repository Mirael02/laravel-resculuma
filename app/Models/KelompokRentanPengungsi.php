<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;

class KelompokRentanPengungsi extends Model
{
    protected $table = 'kelompok_rentan_pengungsi';
    protected $primaryKey = 'kode';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
}
