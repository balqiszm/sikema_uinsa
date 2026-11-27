<?php

namespace App\Models;

use CodeIgniter\Model;

class DokumenPendukungModel extends Model
{
    protected $table            = 'dokumen_pendukung';
    protected $primaryKey       = 'id_dokumen';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_pengajuan',
        'id_lpj',
        'nama_file',
        'path_file',
        'ukuran_kb',
        'tanggal_unggah',
    ];

    protected $useTimestamps = false;
}
