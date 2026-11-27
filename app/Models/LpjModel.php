<?php

namespace App\Models;

use CodeIgniter\Model;

class LpjModel extends Model
{
    protected $table            = 'lpj';
    protected $primaryKey       = 'id_lpj';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_pengajuan',
        'file_lpj',
        'versi_revisi',
        'tanggal_unggah',
        'status_verifikasi',
    ];

    protected $useTimestamps = false;
}
