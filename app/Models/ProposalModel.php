<?php

namespace App\Models;

use CodeIgniter\Model;

class ProposalModel extends Model
{
    protected $table            = 'proposal';
    protected $primaryKey       = 'id_proposal';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_pengajuan',
        'file_proposal',
        'versi_revisi',
        'tanggal_unggah',
    ];

    protected $useTimestamps = false;
}
