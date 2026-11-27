<?php

namespace App\Models;

use CodeIgniter\Model;

class RabModel extends Model
{
    protected $table            = 'rab';
    protected $primaryKey       = 'id_rab';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_pengajuan',
        'total_anggaran',
        'status_kesesuaian',
    ];

    protected $useTimestamps = false;
}
