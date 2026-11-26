<?php

namespace App\Models;

use CodeIgniter\Model;

class PenggunaModel extends Model
{
    protected $table            = 'pengguna';
    protected $primaryKey       = 'id_pengguna';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'id_role',
        'id_organisasi',
        'nama',
        'username_email',
        'password_hash',
        'status_akun',
        'no_whatsapp',
        'last_login'
    ];
}
