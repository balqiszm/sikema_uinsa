<?php

namespace App\Models;

use CodeIgniter\Model;

class RiwayatStatusModel extends Model
{
    protected $table            = 'riwayat_status';
    protected $primaryKey       = 'id_riwayat';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_pengajuan',
        'id_peminjaman',
        'id_pelaku',
        'tahap_proses',
        'status',
        'aksi',
        'waktu',
    ];

    protected $useTimestamps = false;
}
