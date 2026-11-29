<?php

namespace App\Controllers\Pengaju;

use App\Models\PengajuanDanaModel;
use App\Models\PengajuanKegiatanModel;

class SkDanaController extends BasePengajuController
{
    /**
     * Daftar SK, Dana & Pelaksanaan milik organisasi pengaju.
     */
    public function index()
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Akun pengaju belum terhubung ke unit organisasi.');
        }

        $db = \Config\Database::connect();
        $kegiatanList = $db->table('pengajuan_kegiatan pk')
            ->select('pk.*, rab.id_rab, rab.total_anggaran, rab.status_kesesuaian')
            ->join('rab', 'rab.id_pengajuan = pk.id_pengajuan', 'left')
            ->where('pk.id_organisasi', $pengaju['id_organisasi'])
            ->whereIn('pk.status_pengajuan', ['Disetujui', 'Selesai'])
            ->orderBy('pk.id_pengajuan', 'DESC')
            ->get()
            ->getResultArray();

        $danaByPengajuan  = [];
        $nodinByPengajuan = [];
        $skByPengajuan    = [];

        if (!empty($kegiatanList)) {
            $ids = array_column($kegiatanList, 'id_pengajuan');

            $danaRows = $db->table('pengajuan_dana')
                ->whereIn('id_pengajuan', $ids)
                ->orderBy('id_dana', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($danaRows as $d) {
                $pid = (int) $d['id_pengajuan'];
                if (!isset($danaByPengajuan[$pid])) {
                    $danaByPengajuan[$pid] = $d;
                }
            }

            $docRows = $db->table('nodin_sk ns')
                ->select('ns.*, COALESCE(ns.id_pengajuan, pr.id_pengajuan) AS linked_pengajuan')
                ->join('peminjaman_ruangan pr', 'pr.id_peminjaman = ns.id_peminjaman', 'left')
                ->groupStart()
                    ->whereIn('ns.id_pengajuan', $ids)
                    ->orWhereIn('pr.id_pengajuan', $ids)
                ->groupEnd()
                ->orderBy('ns.tanggal_terbit', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($docRows as $doc) {
                $pid = (int) $doc['linked_pengajuan'];
                if ($doc['jenis_dokumen'] === 'Nota Dinas' && !isset($nodinByPengajuan[$pid])) {
                    $nodinByPengajuan[$pid] = $doc;
                } elseif ($doc['jenis_dokumen'] === 'SK' && !isset($skByPengajuan[$pid])) {
                    $skByPengajuan[$pid] = $doc;
                }
            }
        }

        return view('pengaju/sk_dana/index', [
            'pengaju'          => $pengaju,
            'kegiatanList'     => $kegiatanList,
            'danaByPengajuan'  => $danaByPengajuan,
            'nodinByPengajuan' => $nodinByPengajuan,
            'skByPengajuan'    => $skByPengajuan,
        ]);
    }

    /**
     * Form Ajukan Dana berdasarkan RAB proposal yang disetujui (UC-10).
     */
    public function ajukanDana(int $idPengajuan)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $db        = \Config\Database::connect();
        $pengajuan = $db->table('pengajuan_kegiatan')
            ->where('id_pengajuan', $idPengajuan)
            ->where('id_organisasi', $pengaju['id_organisasi'])
            ->get()
            ->getRowArray();

        if (!$pengajuan) {
            return redirect()->to(base_url('pengaju/sk-dana'))
                ->with('error', 'Kegiatan tidak ditemukan.');
        }

        // BR-08: hanya untuk kegiatan yang proposalnya disetujui
        if (!in_array($pengajuan['status_pengajuan'], ['Disetujui', 'Selesai'], true)) {
            return redirect()->to(base_url('pengaju/kegiatan/detail/' . $idPengajuan))
                ->with('error', 'Pengajuan dana hanya tersedia setelah proposal kegiatan disetujui (BR-08).');
        }

        $existingDana = $db->table('pengajuan_dana')->where('id_pengajuan', $idPengajuan)->get()->getRowArray();
        if ($existingDana) {
            return redirect()->to(base_url('pengaju/sk-dana/status/' . $idPengajuan));
        }

        $rab      = $db->table('rab')->where('id_pengajuan', $idPengajuan)->get()->getRowArray();
        $rabItems = $rab ? $db->table('rab_item')->where('id_rab', $rab['id_rab'])->get()->getResultArray() : [];

        return view('pengaju/sk_dana/ajukan', [
            'pengaju'   => $pengaju,
            'pengajuan' => $pengajuan,
            'rab'       => $rab,
            'rabItems'  => $rabItems,
        ]);
    }

    /**
     * Simpan pengajuan dana (UC-10).
     */
    public function simpanDana(int $idPengajuan)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $db        = \Config\Database::connect();
        $pengajuan = $db->table('pengajuan_kegiatan')
            ->where('id_pengajuan', $idPengajuan)
            ->where('id_organisasi', $pengaju['id_organisasi'])
            ->get()
            ->getRowArray();

        if (!$pengajuan || !in_array($pengajuan['status_pengajuan'], ['Disetujui', 'Selesai'], true)) {
            return redirect()->to(base_url('pengaju/sk-dana'))
                ->with('error', 'Proposal belum disetujui sehingga tidak dapat mengajukan dana.');
        }

        $rab = $db->table('rab')->where('id_pengajuan', $idPengajuan)->get()->getRowArray();
        if (!$rab || (float) $rab['total_anggaran'] <= 0) {
            return redirect()->back()->with('error', 'Data RAB tidak valid.');
        }

        $existing = $db->table('pengajuan_dana')->where('id_pengajuan', $idPengajuan)->get()->getRowArray();
        if ($existing) {
            return redirect()->to(base_url('pengaju/sk-dana/status/' . $idPengajuan));
        }

        $nominal = (float) ($this->request->getPost('nominal') ?: $rab['total_anggaran']);
        if ($nominal <= 0) {
            $nominal = (float) $rab['total_anggaran'];
        }

        // BR-09: HIMA & UKM/DEMA Fakultas -> Fakultas/Akademik (role 3); UKM/DEMA Univ -> Wakil Rektor (role 4)
        $jenis        = $pengaju['jenis_organisasi'] ?? '';
        $examinerRole = in_array($jenis, ['UKM Universitas', 'DEMA Universitas'], true) ? 4 : 3;
        $examinerName = $examinerRole === 4 ? 'Wakil Rektor' : 'Fakultas/Akademik';

        $danaModel = new PengajuanDanaModel();
        $db->transStart();
        $danaModel->insert([
            'id_pengajuan'       => $idPengajuan,
            'id_rab'             => (int) $rab['id_rab'],
            'nominal'            => $nominal,
            'status_pemeriksaan' => 'Diajukan',
            'status_pencairan'   => 'Belum Cair',
        ]);

        $this->recordRiwayat(
            (int) $pengaju['id_pengguna'],
            'Dana',
            'Diajukan',
            ($pengaju['nama_organisasi'] ?? 'Pengaju') . ' — Mengajukan dana Rp ' . number_format($nominal, 0, ',', '.') . ' ke ' . $examinerName,
            $idPengajuan,
            null
        );

        $this->notifyRole(
            $examinerRole,
            'Pengajuan dana baru untuk "' . $pengajuan['nama_kegiatan'] . '" (Rp ' . number_format($nominal, 0, ',', '.') . ') menunggu pemeriksaan RAB.',
            $idPengajuan,
            null
        );
        $db->transComplete();

        return redirect()->to(base_url('pengaju/sk-dana/status/' . $idPengajuan))
            ->with('success', 'Pengajuan dana berhasil dikirim ke ' . $examinerName . '.');
    }

    /**
     * Halaman Status Pengajuan Dana, SK & Pencairan (Layar 31).
     */
    public function statusDana(int $idPengajuan)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $db        = \Config\Database::connect();
        $pengajuan = $db->table('pengajuan_kegiatan')
            ->where('id_pengajuan', $idPengajuan)
            ->where('id_organisasi', $pengaju['id_organisasi'])
            ->get()
            ->getRowArray();

        if (!$pengajuan) {
            return redirect()->to(base_url('pengaju/sk-dana'))
                ->with('error', 'Data kegiatan tidak ditemukan.');
        }

        $rab  = $db->table('rab')->where('id_pengajuan', $idPengajuan)->get()->getRowArray();
        $dana = $db->table('pengajuan_dana')->where('id_pengajuan', $idPengajuan)->orderBy('id_dana', 'DESC')->get()->getRowArray();
        $latestDecision = $dana
            ? $db->table('keputusan k')
                ->select('k.*, p.nama AS nama_pemeriksa, r.nama_role AS role_pemeriksa')
                ->join('pengguna p', 'p.id_pengguna = k.id_pemeriksa', 'left')
                ->join('role r', 'r.id_role = p.id_role', 'left')
                ->where('k.id_pengajuan', $idPengajuan)
                ->where('k.objek_pemeriksaan', 'Pengajuan Dana')
                ->orderBy('k.waktu_keputusan', 'DESC')
                ->get()
                ->getRowArray()
            : null;
        $sk   = $db->table('nodin_sk')->where('id_pengajuan', $idPengajuan)->where('jenis_dokumen', 'SK')->orderBy('tanggal_terbit', 'DESC')->get()->getRowArray();
        $nodin = $db->table('nodin_sk ns')
            ->select('ns.*')
            ->join('peminjaman_ruangan pr', 'pr.id_peminjaman = ns.id_peminjaman', 'left')
            ->where('ns.jenis_dokumen', 'Nota Dinas')
            ->groupStart()
                ->where('ns.id_pengajuan', $idPengajuan)
                ->orWhere('pr.id_pengajuan', $idPengajuan)
            ->groupEnd()
            ->orderBy('ns.tanggal_terbit', 'DESC')
            ->get()
            ->getRowArray();

        $jenis        = $pengaju['jenis_organisasi'] ?? '';
        $pemeriksaRab = in_array($jenis, ['UKM Universitas', 'DEMA Universitas'], true) ? 'Wakil Rektor' : 'Fakultas/Akademik';

        return view('pengaju/sk_dana/status', [
            'pengaju'      => $pengaju,
            'pengajuan'    => $pengajuan,
            'rab'          => $rab,
            'dana'         => $dana,
            'latestDecision' => $latestDecision,
            'sk'           => $sk,
            'nodin'        => $nodin,
            'pemeriksaRab' => $pemeriksaRab,
        ]);
    }

    public function revisiDana(int $idPengajuan)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $db = \Config\Database::connect();
        $pengajuan = $db->table('pengajuan_kegiatan')
            ->where('id_pengajuan', $idPengajuan)
            ->where('id_organisasi', (int) $pengaju['id_organisasi'])
            ->get()
            ->getRowArray();
        $dana = $db->table('pengajuan_dana')
            ->where('id_pengajuan', $idPengajuan)
            ->orderBy('id_dana', 'DESC')
            ->get()
            ->getRowArray();

        if (!$pengajuan || !$dana || $dana['status_pemeriksaan'] !== 'Perlu Revisi') {
            return redirect()->to(base_url('pengaju/sk-dana/status/' . $idPengajuan))
                ->with('error', 'Pengajuan dana tidak ditemukan atau tidak sedang menunggu revisi.');
        }

        $rab = $db->table('rab')->where('id_rab', $dana['id_rab'])->get()->getRowArray();
        $keputusan = $db->table('keputusan')
            ->where('id_pengajuan', $idPengajuan)
            ->where('objek_pemeriksaan', 'Pengajuan Dana')
            ->where('keputusan', 'Revisi')
            ->orderBy('waktu_keputusan', 'DESC')
            ->get()
            ->getRowArray();

        return view('pengaju/sk_dana/revisi', [
            'pengajuan' => $pengajuan,
            'dana'      => $dana,
            'rab'       => $rab,
            'keputusan' => $keputusan,
        ]);
    }

    public function simpanRevisiDana(int $idPengajuan)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $db = \Config\Database::connect();
        $pengajuan = $db->table('pengajuan_kegiatan')
            ->where('id_pengajuan', $idPengajuan)
            ->where('id_organisasi', (int) $pengaju['id_organisasi'])
            ->get()
            ->getRowArray();
        $dana = $db->table('pengajuan_dana')
            ->where('id_pengajuan', $idPengajuan)
            ->orderBy('id_dana', 'DESC')
            ->get()
            ->getRowArray();

        if (!$pengajuan || !$dana || $dana['status_pemeriksaan'] !== 'Perlu Revisi') {
            return redirect()->to(base_url('pengaju/sk-dana/status/' . $idPengajuan))
                ->with('error', 'Pengajuan dana tidak ditemukan atau tidak sedang menunggu revisi.');
        }
        if (!$this->validate(['nominal' => 'required|numeric|greater_than[0]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $nominal = (float) $this->request->getPost('nominal');
        $fallbackRole = in_array($pengaju['jenis_organisasi'] ?? '', ['UKM Universitas', 'DEMA Universitas'], true) ? 4 : 3;
        $examinerRole = $fallbackRole;
        $examinerName = $examinerRole === 4 ? 'Wakil Rektor' : 'Fakultas/Akademik';

        $db->transStart();
        $db->table('pengajuan_dana')
            ->where('id_dana', (int) $dana['id_dana'])
            ->where('id_pengajuan', $idPengajuan)
            ->update([
                'nominal'            => $nominal,
                'status_pemeriksaan' => 'Diajukan',
            ]);
        $this->recordRiwayat(
            (int) $pengaju['id_pengguna'],
            'Pengajuan Dana',
            'Diajukan',
            ($pengaju['nama_organisasi'] ?? 'Pengaju') . ' — Mengajukan kembali revisi dana Rp ' . number_format($nominal, 0, ',', '.'),
            $idPengajuan,
            null
        );
        $this->notifyRole(
            $examinerRole,
            'Revisi pengajuan dana untuk "' . $pengajuan['nama_kegiatan'] . '" telah diajukan kembali.',
            $idPengajuan,
            null
        );
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Gagal mengirim revisi pengajuan dana.');
        }

        return redirect()->to(base_url('pengaju/sk-dana/status/' . $idPengajuan))
            ->with('success', 'Revisi pengajuan dana berhasil dikirim kembali ke ' . $examinerName . '.');
    }

    /**
     * UC-12: Tandai kegiatan masuk tahap Pelaksanaan setelah dokumen & pencairan terpenuhi (BR-10).
     */
    public function tandaiPelaksanaan(int $idPengajuan)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $db        = \Config\Database::connect();
        $pengajuan = $db->table('pengajuan_kegiatan')
            ->where('id_pengajuan', $idPengajuan)
            ->where('id_organisasi', $pengaju['id_organisasi'])
            ->get()
            ->getRowArray();

        if (!$pengajuan || $pengajuan['status_pengajuan'] !== 'Disetujui') {
            return redirect()->back()->with('error', 'Kegiatan belum memenuhi syarat pelaksanaan.');
        }

        $dana  = $db->table('pengajuan_dana')->where('id_pengajuan', $idPengajuan)->orderBy('id_dana', 'DESC')->get()->getRowArray();
        $hasProjectDocument = $db->table('nodin_sk ns')
            ->join('peminjaman_ruangan pr', 'pr.id_peminjaman = ns.id_peminjaman', 'left')
            ->whereIn('ns.jenis_dokumen', ['Nota Dinas', 'SK'])
            ->groupStart()
                ->where('ns.id_pengajuan', $idPengajuan)
                ->orWhere('pr.id_pengajuan', $idPengajuan)
            ->groupEnd()
            ->countAllResults() > 0;

        // BR-10: Nota Dinas/SK terbit atau pencairan dana dicatat
        $syaratTerpenuhi = $hasProjectDocument || ($dana && $dana['status_pencairan'] === 'Cair');
        if (!$syaratTerpenuhi) {
            return redirect()->back()->with('error', 'Tahap Pelaksanaan belum dapat ditandai sebelum Nota Dinas/SK terbit atau dana dicairkan (BR-10).');
        }

        (new PengajuanKegiatanModel())->update($idPengajuan, [
            'tahap_saat_ini' => 'Pelaksanaan',
        ]);

        $this->recordRiwayat(
            (int) $pengaju['id_pengguna'],
            'Pelaksanaan',
            'Pelaksanaan',
            ($pengaju['nama_organisasi'] ?? 'Pengaju') . ' — Memulai pelaksanaan kegiatan',
            $idPengajuan,
            null
        );

        return redirect()->to(base_url('pengaju/lpj'))
            ->with('success', 'Kegiatan "' . $pengajuan['nama_kegiatan'] . '" masuk tahap Pelaksanaan. Layanan unggah LPJ kini tersedia.');
    }
}
