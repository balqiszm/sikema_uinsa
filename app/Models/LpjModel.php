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
        'tanggal_pelaksanaan',
        'lokasi_pelaksanaan',
        'jumlah_peserta_hadir',
        'ketua_pelaksana',
        'bendahara',
        'ringkasan_pelaksanaan',
        'kendala_evaluasi',
        'realisasi_susunan_acara',
        'total_realisasi',
        'catatan_penutup',
        'tanggal_unggah',
        'updated_at',
        'status_verifikasi',
    ];

    protected $useTimestamps = false;
}
