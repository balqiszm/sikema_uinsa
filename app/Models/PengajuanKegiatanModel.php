<?php

namespace App\Models;

use CodeIgniter\Model;

class PengajuanKegiatanModel extends Model
{
    protected $table            = 'pengajuan_kegiatan';
    protected $primaryKey       = 'id_pengajuan';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_organisasi',
        'id_pengaju',
        'kode_pengajuan',
        'nama_kegiatan',
        'deskripsi_konsep',
        'susunan_acara',
        'tanggal_kegiatan',
        'lokasi_kegiatan',
        'jenis_layanan',
        'status_pengajuan',
        'tahap_saat_ini',
        'waktu_submit',
    ];

    protected $useTimestamps = false;
}
