<?php

namespace App\Models;

use CodeIgniter\Model;

class RabItemModel extends Model
{
    protected $table            = 'rab_item';
    protected $primaryKey       = 'id_rab_item';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_rab',
        'uraian_item',
        'jumlah',
        'harga_satuan',
        'subtotal',
    ];

    protected $useTimestamps = false;
}
