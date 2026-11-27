<?php

namespace App\Controllers\Pengaju;

use App\Models\NotifikasiModel;

class NotifikasiController extends BasePengajuController
{
    /**
     * Daftar notifikasi pengguna (UC-06 Layar 25-27).
     */
    public function index()
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju) {
            return redirect()->to(base_url('dashboard'));
        }

        $idPengguna = (int) $pengaju['id_pengguna'];
        $db         = \Config\Database::connect();

        $notifikasi = $db->table('notifikasi n')
            ->select('n.*, pk.nama_kegiatan, pk.kode_pengajuan, pr.kode_peminjaman, r.nama_ruangan')
            ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = n.id_pengajuan', 'left')
            ->join('peminjaman_ruangan pr', 'pr.id_peminjaman = n.id_peminjaman', 'left')
            ->join('ruangan r', 'r.id_ruangan = pr.id_ruangan', 'left')
            ->where('n.id_penerima', $idPengguna)
            ->orderBy('n.waktu', 'DESC')
            ->orderBy('n.id_notifikasi', 'DESC')
            ->get()
            ->getResultArray();

        // UC-06 Alur Utama #3: Tandai telah dibaca saat membuka menu Notifikasi
        $db->table('notifikasi')
            ->where('id_penerima', $idPengguna)
            ->where('status_baca', 'Belum Dibaca')
            ->update(['status_baca' => 'Dibaca']);

        return view('pengaju/notifikasi/index', [
            'pengaju'    => $pengaju,
            'notifikasi' => $notifikasi,
        ]);
    }

    /**
     * Tandai notifikasi dibaca lalu arahkan ke detail terkait (UC-06 #4).
     */
    public function buka(int $idNotifikasi)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju) {
            return redirect()->to(base_url('dashboard'));
        }

        $notifModel = new NotifikasiModel();
        $notif      = $notifModel->find($idNotifikasi);

        if (!$notif || (int) $notif['id_penerima'] !== (int) $pengaju['id_pengguna']) {
            return redirect()->to(base_url('pengaju/notifikasi'))
                ->with('error', 'Notifikasi tidak ditemukan.');
        }

        $notifModel->update($idNotifikasi, ['status_baca' => 'Dibaca']);

        if (!empty($notif['id_peminjaman'])) {
            return redirect()->to(base_url('pengaju/peminjaman/detail/' . $notif['id_peminjaman']));
        }

        if (!empty($notif['id_pengajuan'])) {
            if (stripos((string) $notif['pesan'], 'LPJ') !== false) {
                return redirect()->to(base_url('pengaju/lpj/unggah/' . $notif['id_pengajuan']));
            }
            return redirect()->to(base_url('pengaju/kegiatan/detail/' . $notif['id_pengajuan']));
        }

        return redirect()->to(base_url('pengaju/notifikasi'));
    }
}
