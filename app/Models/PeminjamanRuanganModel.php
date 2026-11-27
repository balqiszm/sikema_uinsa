<?php

namespace App\Models;

use CodeIgniter\Model;

class PeminjamanRuanganModel extends Model
{
    protected $table            = 'peminjaman_ruangan';
    protected $primaryKey       = 'id_peminjaman';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_ruangan',
        'id_pengaju',
        'id_pengajuan',
        'kode_peminjaman',
        'tanggal_pinjam',
        'waktu_mulai',
        'waktu_selesai',
        'jumlah_peserta',
        'keperluan',
        'status_ketersediaan',
        'status_peminjaman',
    ];

    protected $useTimestamps = false;
}
