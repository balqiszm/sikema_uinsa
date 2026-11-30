<?php

namespace App\Models;

use CodeIgniter\Model;

class LpjRealisasiModel extends Model
{
    protected $table            = 'lpj_realisasi';
    protected $primaryKey       = 'id_realisasi';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_lpj',
        'id_rab_item',
        'uraian_pengeluaran',
        'anggaran_rab',
        'realisasi_biaya',
        'keterangan',
    ];

    protected $useTimestamps = false;
}
