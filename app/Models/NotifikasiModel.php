<?php

namespace App\Models;

use CodeIgniter\Model;

class NotifikasiModel extends Model
{
    protected $table            = 'notifikasi';
    protected $primaryKey       = 'id_notifikasi';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_penerima',
        'id_pengajuan',
        'id_peminjaman',
        'pesan',
        'kanal',
        'status_baca',
        'waktu',
    ];

    protected $useTimestamps = false;
}
