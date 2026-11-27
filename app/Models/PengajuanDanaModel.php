<?php

namespace App\Models;

use CodeIgniter\Model;

class PengajuanDanaModel extends Model
{
    protected $table            = 'pengajuan_dana';
    protected $primaryKey       = 'id_dana';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_pengajuan',
        'id_rab',
        'nominal',
        'status_pemeriksaan',
        'status_pencairan',
        'tanggal_pencairan',
    ];

    protected $useTimestamps = false;
}
