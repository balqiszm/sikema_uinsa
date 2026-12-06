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

        $page = max(1, (int) $this->request->getGet('page_notifikasi'));
        $perPage = in_array((int) $this->request->getGet('per_page_notifikasi'), [10, 25, 50, 100], true) ? (int) $this->request->getGet('per_page_notifikasi') : 10;
        $builder = $db->table('notifikasi n')
            ->select('n.*, pk.nama_kegiatan, pk.kode_pengajuan, pr.kode_peminjaman, r.nama_ruangan')
            ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = n.id_pengajuan', 'left')
            ->join('peminjaman_ruangan pr', 'pr.id_peminjaman = n.id_peminjaman', 'left')
            ->join('ruangan r', 'r.id_ruangan = pr.id_ruangan', 'left')
            ->where('n.id_penerima', $idPengguna)
            ->orderBy('n.waktu', 'DESC')
            ->orderBy('n.id_notifikasi', 'DESC');
        $countBuilder = clone $builder;
        $pager = service('pager');
        $pager->makeLinks($page, $perPage, $countBuilder->countAllResults(), 'si_kema', 0, 'notifikasi');
        $notifikasi = $builder->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        return view('pengaju/notifikasi/index', [
            'pengaju'    => $pengaju,
            'notifikasi' => $notifikasi,
            'pager' => $pager,
            'pagerGroup' => 'notifikasi',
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
            $message = (string) $notif['pesan'];
            if (stripos($message, 'LPJ') !== false) {
                return redirect()->to(base_url('pengaju/lpj/unggah/' . $notif['id_pengajuan']));
            }
            if (preg_match('/\b(SK|Nota Dinas|dana|pencairan|pelaksanaan)\b/i', $message)) {
                return redirect()->to(base_url('pengaju/sk-dana'));
            }
            return redirect()->to(base_url('pengaju/kegiatan/detail/' . $notif['id_pengajuan']));
        }

        return redirect()->to(base_url('pengaju/notifikasi'));
    }
}
