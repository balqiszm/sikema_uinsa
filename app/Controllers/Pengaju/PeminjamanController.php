<?php

namespace App\Controllers\Pengaju;

use App\Models\PeminjamanRuanganModel;

class PeminjamanController extends BasePengajuController
{
    /**
     * Daftar peminjaman ruangan organisasi pengaju (Layar 09, 12).
     */
    public function index()
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Akun pengaju belum terhubung ke unit organisasi.');
        }

        $statusFilter = strtolower(trim((string) $this->request->getGet('status')));
        $statusFilter = in_array($statusFilter, ['dicek', 'revisi', 'disetujui', 'ditolak'], true)
            ? $statusFilter
            : 'semua';
        $search = trim((string) $this->request->getGet('q'));
        $db           = \Config\Database::connect();

        $builder = $db->table('peminjaman_ruangan pr')
            ->select('pr.*, r.nama_ruangan, r.gedung_lokasi, pk.nama_kegiatan, pk.kode_pengajuan')
            ->join('ruangan r', 'r.id_ruangan = pr.id_ruangan', 'left')
            ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = pr.id_pengajuan', 'left')
            ->join('pengguna p', 'p.id_pengguna = pr.id_pengaju', 'inner')
            ->where('p.id_organisasi', $pengaju['id_organisasi']);

        if ($search !== '') {
            $builder->groupStart()
                ->like('pr.kode_peminjaman', $search)
                ->orLike('pr.keperluan', $search)
                ->orLike('r.nama_ruangan', $search)
                ->orLike('pk.nama_kegiatan', $search)
                ->orLike('pk.kode_pengajuan', $search)
                ->groupEnd();
        }
        if ($statusFilter === 'dicek') {
            $builder->whereIn('pr.status_peminjaman', ['Diajukan', 'Diproses']);
        } elseif ($statusFilter === 'revisi') {
            $builder->where('pr.status_peminjaman', 'Perlu Revisi');
        } elseif ($statusFilter === 'disetujui') {
            $builder->where('pr.status_peminjaman', 'Disetujui');
        } elseif ($statusFilter === 'ditolak') {
            $builder->whereIn('pr.status_peminjaman', ['Ditolak', 'Dibatalkan']);
        }
        $page = max(1, (int) $this->request->getGet('page_peminjaman'));
        $perPage = in_array((int) $this->request->getGet('per_page_peminjaman'), [10, 25, 50, 100], true) ? (int) $this->request->getGet('per_page_peminjaman') : 10;
        $builder->orderBy('pr.id_peminjaman', 'DESC');
        $countBuilder = clone $builder;
        $pager = service('pager');
        $pager->makeLinks($page, $perPage, $countBuilder->countAllResults(), 'si_kema', 0, 'peminjaman');
        $rows = $builder->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        return view('pengaju/peminjaman/index', [
            'pengaju'      => $pengaju,
            'peminjaman'   => $rows,
            'statusFilter' => $statusFilter,
            'search'       => $search,
            'pager'       => $pager,
            'pagerGroup'  => 'peminjaman',
        ]);
    }

    /**
     * Form Ajukan Peminjaman Ruangan & Jadwal (Layar 10).
     */
    public function ajukan()
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Akun pengaju belum terhubung ke unit organisasi.');
        }

        $db       = \Config\Database::connect();
        $ruangans = $db->table('ruangan')
            ->where('status_aktif', 'Aktif')
            ->orderBy('nama_ruangan', 'ASC')
            ->get()
            ->getResultArray();

        $approvedProposals = $db->table('pengajuan_kegiatan')
            ->where('id_organisasi', $pengaju['id_organisasi'])
            ->where('status_pengajuan', 'Disetujui')
            ->orderBy('COALESCE(waktu_submit, created_at)', 'DESC', false)
            ->orderBy('id_pengajuan', 'DESC')
            ->get()
            ->getResultArray();

        return view('pengaju/peminjaman/form', [
            'pengaju'           => $pengaju,
            'ruangans'          => $ruangans,
            'approvedProposals' => $approvedProposals,
        ]);
    }

    /**
     * Endpoint JSON jadwal ruangan untuk pengecekan bentrok pada form (UC-07 #2).
     */
    public function jadwalJson()
    {
        $idRuangan = (int) $this->request->getGet('id_ruangan');
        $tanggal   = trim((string) $this->request->getGet('tanggal'));

        if ($idRuangan <= 0 || $tanggal === '') {
            return $this->response->setJSON(['slots' => []]);
        }

        $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $tanggal) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Format tanggal tidak valid.']);
        }

        $db = \Config\Database::connect();

        $jadwal = $db->table('jadwal_ruangan')
            ->select('waktu_mulai, waktu_selesai, keterangan')
            ->where('id_ruangan', $idRuangan)
            ->where('tanggal', $tanggal)
            ->orderBy('waktu_mulai', 'ASC')
            ->get()
            ->getResultArray();

        $pinjaman = $db->table('peminjaman_ruangan')
            ->select('waktu_mulai, waktu_selesai, keperluan, status_peminjaman')
            ->where('id_ruangan', $idRuangan)
            ->where('tanggal_pinjam', $tanggal)
            ->whereIn('status_peminjaman', ['Diajukan', 'Diproses', 'Disetujui'])
            ->orderBy('waktu_mulai', 'ASC')
            ->get()
            ->getResultArray();

        $slots = [];
        foreach ($jadwal as $j) {
            $slots[] = [
                'mulai'        => substr((string) $j['waktu_mulai'], 0, 5),
                'selesai'      => substr((string) $j['waktu_selesai'], 0, 5),
                'label'        => ($j['keterangan'] ?: 'Jadwal Terpakai'),
                'status'       => 'Disetujui',
                'status_label' => 'Sudah disetujui',
            ];
        }
        foreach ($pinjaman as $p) {
            $isApproved = $p['status_peminjaman'] === 'Disetujui';
            $slots[]    = [
                'mulai'        => substr((string) $p['waktu_mulai'], 0, 5),
                'selesai'      => substr((string) $p['waktu_selesai'], 0, 5),
                'label'        => (string) ($p['keperluan'] ?: 'Peminjaman Ruangan'),
                'status'       => $isApproved ? 'Disetujui' : 'Menunggu',
                'status_label' => $isApproved ? 'Sudah disetujui' : 'Menunggu persetujuan',
            ];
        }

        usort($slots, static fn ($a, $b) => strcmp($a['mulai'], $b['mulai']));

        return $this->response->setJSON(['slots' => $slots]);
    }

    /**
     * Simpan pengajuan peminjaman ruangan (Layar 10 -> Layar 13).
     */
    public function simpan()
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $rules = [
            'id_ruangan'     => 'required|is_natural_no_zero',
            'tanggal_pinjam' => 'required|valid_date[Y-m-d]',
            'waktu_mulai'    => 'required',
            'waktu_selesai'  => 'required',
            'jumlah_peserta' => 'required|is_natural_no_zero',
            'keperluan'      => 'required|min_length[3]|max_length[255]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $idRuangan     = (int) $this->request->getPost('id_ruangan');
        $tanggalPinjam = (string) $this->request->getPost('tanggal_pinjam');
        $waktuMulai    = (string) $this->request->getPost('waktu_mulai');
        $waktuSelesai  = (string) $this->request->getPost('waktu_selesai');
        $jumlahPeserta = (int) $this->request->getPost('jumlah_peserta');
        $keperluan     = trim((string) $this->request->getPost('keperluan'));
        $keterkaitan   = (string) $this->request->getPost('keterkaitan');
        $idPengajuan   = $keterkaitan === 'proposal' ? (int) $this->request->getPost('id_pengajuan') : null;

        $db = \Config\Database::connect();
        if ($idPengajuan !== null) {
            if ($idPengajuan <= 0) {
                return redirect()->back()->withInput()->with('errors', ['Pilih proposal yang disetujui atau pilih Tanpa proposal.']);
            }
            $prop = $db->table('pengajuan_kegiatan')
                ->where('id_pengajuan', $idPengajuan)
                ->where('id_organisasi', $pengaju['id_organisasi'])
                ->get()
                ->getRowArray();
            if (!$prop) {
                return redirect()->back()->withInput()->with('errors', ['Proposal tidak ditemukan.']);
            }
            if ($prop['status_pengajuan'] !== 'Disetujui') {
                return redirect()->back()->withInput()->with('errors', ['Peminjaman ruangan hanya dapat dikaitkan dengan proposal yang berstatus Disetujui.']);
            }
        }

        $validationError = $this->roomBookingValidationError(
            $idRuangan,
            $tanggalPinjam,
            $waktuMulai,
            $waktuSelesai,
            $jumlahPeserta
        );
        if ($validationError !== null) {
            return redirect()->back()->withInput()->with('errors', [$validationError]);
        }

        $kode            = 'PJM-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
        $peminjamanModel = new PeminjamanRuanganModel();

        $db->transStart();
        $peminjamanModel->insert([
            'id_ruangan'          => $idRuangan,
            'id_pengaju'          => (int) $pengaju['id_pengguna'],
            'id_pengajuan'        => $idPengajuan,
            'kode_peminjaman'     => $kode,
            'tanggal_pinjam'      => $tanggalPinjam,
            'waktu_mulai'         => $waktuMulai,
            'waktu_selesai'       => $waktuSelesai,
            'jumlah_peserta'      => $jumlahPeserta,
            'keperluan'           => $keperluan,
            'status_ketersediaan' => 'Belum Dicek',
            'status_peminjaman'   => 'Diajukan',
        ]);
        $idPeminjaman = (int) $peminjamanModel->getInsertID();

        $this->recordRiwayat(
            (int) $pengaju['id_pengguna'],
            'Diajukan',
            'Diajukan',
            ($pengaju['nama_organisasi'] ?? 'Pengaju') . ' — Mengajukan peminjaman ruangan (' . $kode . ')',
            $idPengajuan,
            $idPeminjaman
        );

        // Semua pengaju peminjaman ruangan diperiksa Fakultas/Akademik (role 3) — BR-06
        $this->notifyRole(
            3,
            'Permohonan peminjaman ruangan ' . $kode . ' (' . $keperluan . ') menunggu pemeriksaan Fakultas/Akademik.',
            $idPengajuan,
            $idPeminjaman
        );
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('errors', ['Gagal menyimpan permohonan peminjaman ruangan.']);
        }

        $detail = $db->table('peminjaman_ruangan pr')
            ->select('pr.*, r.nama_ruangan, r.gedung_lokasi')
            ->join('ruangan r', 'r.id_ruangan = pr.id_ruangan', 'left')
            ->where('pr.id_peminjaman', $idPeminjaman)
            ->get()
            ->getRowArray();

        return view('pengaju/peminjaman/konfirmasi', [
            'pengaju'    => $pengaju,
            'peminjaman' => $detail,
        ]);
    }

    public function revisi(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $db = \Config\Database::connect();
        $peminjaman = $db->table('peminjaman_ruangan')
            ->where('id_peminjaman', $id)
            ->where('id_pengaju', (int) $pengaju['id_pengguna'])
            ->get()
            ->getRowArray();

        if (!$peminjaman || $peminjaman['status_peminjaman'] !== 'Perlu Revisi') {
            return redirect()->to(base_url('pengaju/peminjaman'))
                ->with('error', 'Permohonan tidak ditemukan atau tidak sedang menunggu revisi.');
        }

        $ruangans = $db->table('ruangan')
            ->where('status_aktif', 'Aktif')
            ->orderBy('nama_ruangan', 'ASC')
            ->get()
            ->getResultArray();
        $keputusan = $db->table('keputusan')
            ->where('id_peminjaman', $id)
            ->where('objek_pemeriksaan', 'Peminjaman Ruangan')
            ->where('keputusan', 'Revisi')
            ->orderBy('waktu_keputusan', 'DESC')
            ->get()
            ->getRowArray();

        return view('pengaju/peminjaman/revisi', [
            'peminjaman' => $peminjaman,
            'ruangans'   => $ruangans,
            'keputusan'  => $keputusan,
        ]);
    }

    public function simpanRevisi(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $db = \Config\Database::connect();
        $peminjaman = $db->table('peminjaman_ruangan')
            ->where('id_peminjaman', $id)
            ->where('id_pengaju', (int) $pengaju['id_pengguna'])
            ->get()
            ->getRowArray();

        if (!$peminjaman || $peminjaman['status_peminjaman'] !== 'Perlu Revisi') {
            return redirect()->to(base_url('pengaju/peminjaman'))
                ->with('error', 'Permohonan tidak ditemukan atau tidak sedang menunggu revisi.');
        }

        $rules = [
            'id_ruangan'     => 'required|is_natural_no_zero',
            'tanggal_pinjam' => 'required|valid_date[Y-m-d]',
            'waktu_mulai'    => 'required',
            'waktu_selesai'  => 'required',
            'jumlah_peserta' => 'required|is_natural_no_zero',
            'keperluan'      => 'required|min_length[3]|max_length[255]',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $idRuangan     = (int) $this->request->getPost('id_ruangan');
        $tanggalPinjam = (string) $this->request->getPost('tanggal_pinjam');
        $waktuMulai    = (string) $this->request->getPost('waktu_mulai');
        $waktuSelesai  = (string) $this->request->getPost('waktu_selesai');
        $jumlahPeserta = (int) $this->request->getPost('jumlah_peserta');
        $keperluan     = trim((string) $this->request->getPost('keperluan'));

        $validationError = $this->roomBookingValidationError(
            $idRuangan,
            $tanggalPinjam,
            $waktuMulai,
            $waktuSelesai,
            $jumlahPeserta,
            $id
        );
        if ($validationError !== null) {
            return redirect()->back()->withInput()->with('errors', [$validationError]);
        }

        $db->transStart();
        $db->table('peminjaman_ruangan')
            ->where('id_peminjaman', $id)
            ->update([
                'id_ruangan'          => $idRuangan,
                'tanggal_pinjam'      => $tanggalPinjam,
                'waktu_mulai'         => $waktuMulai,
                'waktu_selesai'       => $waktuSelesai,
                'jumlah_peserta'      => $jumlahPeserta,
                'keperluan'           => $keperluan,
                'status_ketersediaan' => 'Belum Dicek',
                'status_peminjaman'   => 'Diajukan',
            ]);

        $this->recordRiwayat(
            (int) $pengaju['id_pengguna'],
            'Peminjaman Ruangan',
            'Diajukan',
            ($pengaju['nama_organisasi'] ?? 'Pengaju') . ' — Mengajukan kembali revisi peminjaman ruangan (' . $peminjaman['kode_peminjaman'] . ')',
            $peminjaman['id_pengajuan'] ? (int) $peminjaman['id_pengajuan'] : null,
            $id
        );
        $this->notifyRole(
            3,
            'Revisi peminjaman ruangan ' . $peminjaman['kode_peminjaman'] . ' telah diajukan kembali.',
            $peminjaman['id_pengajuan'] ? (int) $peminjaman['id_pengajuan'] : null,
            $id
        );
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('errors', ['Gagal mengirim revisi peminjaman ruangan.']);
        }

        return redirect()->to(base_url('pengaju/peminjaman/detail/' . $id))
            ->with('success', 'Revisi peminjaman ruangan berhasil dikirim kembali ke Fakultas/Akademik.');
    }

    /**
     * Detail & Status Peminjaman Ruangan (Layar 14).
     */
    public function detail(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $db = \Config\Database::connect();
        $peminjaman = $db->table('peminjaman_ruangan pr')
            ->select('pr.*, r.nama_ruangan, r.gedung_lokasi, r.kapasitas, pk.nama_kegiatan, pk.kode_pengajuan, p.id_organisasi')
            ->join('ruangan r', 'r.id_ruangan = pr.id_ruangan', 'left')
            ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = pr.id_pengajuan', 'left')
            ->join('pengguna p', 'p.id_pengguna = pr.id_pengaju', 'inner')
            ->where('pr.id_peminjaman', $id)
            ->get()
            ->getRowArray();

        if (!$peminjaman || (int) $peminjaman['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return redirect()->to(base_url('pengaju/peminjaman'))
                ->with('error', 'Data peminjaman tidak ditemukan atau bukan milik organisasi Anda.');
        }

        $nodin = $db->table('nodin_sk ns')
            ->select('ns.*, p.nama AS nama_penerbit, r.nama_role AS role_penerbit')
            ->join('pengguna p', 'p.id_pengguna = ns.id_penerbit', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('ns.id_peminjaman', $id)
            ->where('ns.jenis_dokumen', 'Nota Dinas')
            ->orderBy('ns.tanggal_terbit', 'DESC')
            ->get()
            ->getRowArray();

        $keputusan = $db->table('keputusan k')
            ->select('k.*, p.nama AS nama_pemeriksa, r.nama_role AS role_pemeriksa')
            ->join('pengguna p', 'p.id_pengguna = k.id_pemeriksa', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('k.id_peminjaman', $id)
            ->where('k.objek_pemeriksaan', 'Peminjaman Ruangan')
            ->orderBy('k.waktu_keputusan', 'DESC')
            ->get()
            ->getRowArray();

        return view('pengaju/peminjaman/detail', [
            'pengaju'    => $pengaju,
            'peminjaman' => $peminjaman,
            'nodin'      => $nodin,
            'keputusan'  => $keputusan,
        ]);
    }
}
