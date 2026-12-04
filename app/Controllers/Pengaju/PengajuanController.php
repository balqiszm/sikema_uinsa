<?php

namespace App\Controllers\Pengaju;

use App\Libraries\PemeriksaWorkflow;
use App\Models\DokumenPendukungModel;
use App\Models\PeminjamanRuanganModel;
use App\Models\PengajuanKegiatanModel;
use App\Models\ProposalModel;
use App\Models\RabItemModel;
use App\Models\RabModel;

class PengajuanController extends BasePengajuController
{
    /**
     * Daftar pengajuan kegiatan milik organisasi pengaju (Pengajuan Saya).
     */
    public function index()
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Akun pengaju belum terhubung ke unit organisasi.');
        }

        $statusFilter = strtolower(trim((string) $this->request->getGet('status')));
        $statusFilter = in_array($statusFilter, ['draft', 'diproses', 'revisi', 'disetujui', 'selesai', 'ditolak'], true)
            ? $statusFilter
            : 'semua';
        $search = trim((string) $this->request->getGet('q'));

        $db = \Config\Database::connect();
        $items = [];

        $proposalBuilder = $db->table('pengajuan_kegiatan pk')
            ->select(
                'pk.*, ' .
                '(SELECT l.status_verifikasi FROM lpj l WHERE l.id_pengajuan = pk.id_pengajuan ' .
                'ORDER BY l.versi_revisi DESC, l.id_lpj DESC LIMIT 1) AS lpj_status',
                false
            )
            ->where('pk.id_organisasi', (int) $pengaju['id_organisasi']);

        if ($search !== '') {
            $proposalBuilder->groupStart()
                ->like('pk.nama_kegiatan', $search)
                ->orLike('pk.kode_pengajuan', $search)
                ->groupEnd();
        }

        foreach ($proposalBuilder
            ->orderBy('COALESCE(pk.waktu_submit, pk.created_at)', 'DESC', false)
            ->orderBy('pk.id_pengajuan', 'DESC')
            ->get()
            ->getResultArray() as $row
        ) {
            $id = (int) $row['id_pengajuan'];
            $status = ($row['status_pengajuan'] === 'Selesai'
                || $row['tahap_saat_ini'] === 'Selesai'
                || $row['lpj_status'] === 'Disetujui')
                ? 'Selesai'
                : $row['status_pengajuan'];
            $resumeUrl = match ($row['tahap_saat_ini']) {
                'Langkah 2: Dokumen' => base_url('pengaju/kegiatan/dokumen/' . $id),
                'Langkah 3: Ruangan' => base_url('pengaju/kegiatan/ruangan/' . $id),
                'Langkah 4: Review & Submit' => base_url('pengaju/kegiatan/review/' . $id),
                default => base_url('pengaju/kegiatan/edit/' . $id),
            };
            $items[] = [
                'type'           => 'proposal',
                'id'             => $id,
                'reference'      => $row['kode_pengajuan'],
                'name'           => $row['nama_kegiatan'],
                'date'           => $row['waktu_submit'] ?: $row['created_at'],
                'sort_date'      => $row['waktu_submit'] ?: $row['created_at'],
                'stage'          => $row['tahap_saat_ini'] ?: '-',
                'display_status' => $status,
                'url'            => $status === 'Draft'
                    ? $resumeUrl
                    : ($status === 'Perlu Revisi'
                        ? base_url('pengaju/kegiatan/revisi/' . $id)
                        : base_url('pengaju/kegiatan/detail/' . $id)),
            ];
        }

        $filtered = array_values(array_filter($items, static function (array $item) use ($statusFilter): bool {
            $status = $item['display_status'];
            return match ($statusFilter) {
                'draft'     => $status === 'Draft',
                'diproses'  => in_array($status, ['Diajukan', 'Diproses'], true),
                'revisi'    => $status === 'Perlu Revisi',
                'disetujui' => $status === 'Disetujui',
                'selesai'   => $status === 'Selesai',
                'ditolak'   => $status === 'Ditolak',
                default     => true,
            };
        }));

        return view('pengaju/pengajuan_index', [
            'pengaju'      => $pengaju,
            'pengajuan'    => $filtered,
            'statusFilter' => $statusFilter,
            'search'       => $search,
        ]);
    }

    /**
     * Form Langkah 1: Info Kegiatan (pengajuan baru).
     */
    public function ajukan()
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Akun pengaju belum terhubung ke unit organisasi.');
        }

        return view('pengaju/ajukan_kegiatan', [
            'pengaju'        => $pengaju,
            'jalurPemeriksa' => $this->getJalurPemeriksa($pengaju),
            'pengajuan'      => null,
            'rabItems'       => [],
            'totalAnggaran'  => 0,
        ]);
    }

    /**
     * Form Langkah 1: Edit draft yang sudah tersimpan.
     */
    public function edit(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Akun pengaju belum terhubung ke unit organisasi.');
        }

        $pengajuanModel = new PengajuanKegiatanModel();
        $pengajuan      = $pengajuanModel->find($id);

        if (!$pengajuan || (int) $pengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return redirect()->to(base_url('pengaju/pengajuan'))
                ->with('error', 'Pengajuan tidak ditemukan atau bukan milik organisasi Anda.');
        }

        if ($pengajuan['status_pengajuan'] !== 'Draft') {
            return redirect()->to(base_url('pengaju/kegiatan/detail/' . $id))
                ->with('error', 'Hanya pengajuan berstatus Draft yang dapat diubah melalui wizard.');
        }

        $rabModel      = new RabModel();
        $rabItemModel  = new RabItemModel();
        $rab           = $rabModel->where('id_pengajuan', $id)->first();
        $rabItems      = $rab ? $rabItemModel->where('id_rab', $rab['id_rab'])->findAll() : [];
        $totalAnggaran = $rab ? (float) $rab['total_anggaran'] : 0;

        return view('pengaju/ajukan_kegiatan', [
            'pengaju'        => $pengaju,
            'jalurPemeriksa' => $this->getJalurPemeriksa($pengaju),
            'pengajuan'      => $pengajuan,
            'rabItems'       => $rabItems,
            'totalAnggaran'  => $totalAnggaran,
        ]);
    }

    /**
     * Simpan Draft atau Lanjut ke Langkah 2: Dokumen.
     */
    public function simpan()
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Akun pengaju belum terhubung ke unit organisasi.');
        }

        $action      = $this->request->getPost('submit_action') === 'lanjut' ? 'lanjut' : 'draft';
        $idPengajuan = (int) $this->request->getPost('id_pengajuan');

        $rules = [
            'nama_kegiatan'    => 'required|min_length[3]|max_length[200]',
            'tanggal_kegiatan' => 'required|valid_date[Y-m-d]',
        ];

        $messages = [
            'nama_kegiatan' => [
                'required'   => 'Nama kegiatan wajib diisi.',
                'min_length' => 'Nama kegiatan minimal 3 karakter.',
                'max_length' => 'Nama kegiatan maksimal 200 karakter.',
            ],
            'tanggal_kegiatan' => [
                'required'   => 'Tanggal kegiatan wajib diisi.',
                'valid_date' => 'Format tanggal kegiatan tidak valid.',
            ],
        ];

        if ($action === 'lanjut') {
            $rules['lokasi_kegiatan']  = 'required|max_length[200]';
            $rules['deskripsi_konsep'] = 'required';
            $messages['lokasi_kegiatan'] = [
                'required'   => 'Lokasi kegiatan wajib diisi untuk melanjutkan.',
                'max_length' => 'Lokasi kegiatan maksimal 200 karakter.',
            ];
            $messages['deskripsi_konsep'] = [
                'required' => 'Deskripsi/konsep kegiatan wajib diisi untuk melanjutkan.',
            ];
        }

        if (!$this->validate($rules, $messages)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $hasRabInput = is_array($this->request->getPost('rab_uraian'));
        $items       = [];
        $totalAnggaran = 0.0;
        if ($hasRabInput) {
            [$items, $totalAnggaran, $rabErrors] = $this->parseRabInput(false);
            if (!empty($rabErrors)) {
                return redirect()->back()
                    ->withInput()
                    ->with('errors', $rabErrors);
            }
        }

        $pengajuanModel = new PengajuanKegiatanModel();
        $rabModel       = new RabModel();
        $rabItemModel   = new RabItemModel();

        if ($idPengajuan > 0) {
            $existing = $pengajuanModel->find($idPengajuan);
            if (!$existing || (int) $existing['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
                return redirect()->to(base_url('pengaju/pengajuan'))
                    ->with('error', 'Pengajuan tidak ditemukan atau bukan milik organisasi Anda.');
            }
            if ($existing['status_pengajuan'] !== 'Draft') {
                return redirect()->to(base_url('pengaju/kegiatan/detail/' . $idPengajuan))
                    ->with('error', 'Hanya pengajuan berstatus Draft yang dapat diubah.');
            }
        }

        $tahap = $action === 'lanjut' ? 'Langkah 2: Dokumen' : 'Langkah 1: Info Kegiatan';

        $dataPengajuan = [
            'id_organisasi'    => (int) $pengaju['id_organisasi'],
            'id_pengaju'       => (int) $pengaju['id_pengguna'],
            'nama_kegiatan'    => trim((string) $this->request->getPost('nama_kegiatan')),
            'tanggal_kegiatan' => $this->request->getPost('tanggal_kegiatan'),
            'lokasi_kegiatan'  => trim((string) $this->request->getPost('lokasi_kegiatan')),
            'deskripsi_konsep' => trim((string) $this->request->getPost('deskripsi_konsep')),
            'jenis_layanan'    => 'Proposal Kegiatan',
            'status_pengajuan' => 'Draft',
            'tahap_saat_ini'   => $tahap,
        ];

        $db = \Config\Database::connect();
        $db->transStart();

        if ($idPengajuan > 0) {
            $pengajuanModel->update($idPengajuan, $dataPengajuan);
        } else {
            $dataPengajuan['kode_pengajuan'] = 'PRP-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
            $pengajuanModel->insert($dataPengajuan);
            $idPengajuan = (int) $pengajuanModel->getInsertID();
        }

        if ($hasRabInput) {
            $existingRab = $rabModel->where('id_pengajuan', $idPengajuan)->first();
            if ($existingRab) {
                $idRab = (int) $existingRab['id_rab'];
                $rabModel->update($idRab, [
                    'total_anggaran'    => $totalAnggaran,
                    'status_kesesuaian' => 'Belum Diperiksa',
                ]);
                $rabItemModel->where('id_rab', $idRab)->delete();
            } else {
                $rabModel->insert([
                    'id_pengajuan'      => $idPengajuan,
                    'total_anggaran'    => $totalAnggaran,
                    'status_kesesuaian' => 'Belum Diperiksa',
                ]);
                $idRab = (int) $rabModel->getInsertID();
            }

            foreach ($items as $item) {
                $item['id_rab'] = $idRab;
                $rabItemModel->insert($item);
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()
                ->withInput()
                ->with('errors', ['Terjadi kesalahan saat menyimpan data pengajuan ke database.']);
        }

        if ($action === 'lanjut') {
            return redirect()->to(base_url('pengaju/kegiatan/dokumen/' . $idPengajuan))
                ->with('success', 'Langkah 1 berhasil disimpan. Silakan unggah dokumen proposal.');
        }

        return redirect()->to(base_url('pengaju/pengajuan?status=draft'))
            ->with('success', 'Draft pengajuan kegiatan berhasil disimpan.');
    }

    /**
     * Halaman Langkah 2: Dokumen (Upload Proposal PDF & Dokumen Pendukung).
     */
    public function dokumen(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Akun pengaju belum terhubung ke unit organisasi.');
        }

        $pengajuan = (new PengajuanKegiatanModel())->find($id);
        if (!$pengajuan || (int) $pengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return redirect()->to(base_url('pengaju/pengajuan'))
                ->with('error', 'Pengajuan tidak ditemukan atau bukan milik organisasi Anda.');
        }

        if ($pengajuan['status_pengajuan'] !== 'Draft') {
            return redirect()->to(base_url('pengaju/kegiatan/detail/' . $id));
        }

        $db           = \Config\Database::connect();
        $proposal     = $db->table('proposal')->where('id_pengajuan', $id)->orderBy('versi_revisi', 'DESC')->get()->getRowArray();
        $pendukung    = $db->table('dokumen_pendukung')->where('id_pengajuan', $id)->where('id_lpj IS NULL', null, false)->orderBy('tanggal_unggah', 'DESC')->get()->getResultArray();
        $nodinRuangan = $this->getRelatedNodinRuangan($id);

        return view('pengaju/dokumen', [
            'pengaju'      => $pengaju,
            'pengajuan'    => $pengajuan,
            'proposal'     => $proposal,
            'pendukung'    => $pendukung,
            'nodinRuangan' => $nodinRuangan,
        ]);
    }

    /**
     * Simpan upload berkas pada Langkah 2.
     */
    public function simpanDokumen(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Akun pengaju belum terhubung ke unit organisasi.');
        }

        $pengajuanModel = new PengajuanKegiatanModel();
        $pengajuan      = $pengajuanModel->find($id);
        if (!$pengajuan || (int) $pengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi'] || $pengajuan['status_pengajuan'] !== 'Draft') {
            return redirect()->to(base_url('pengaju/pengajuan'))
                ->with('error', 'Pengajuan tidak valid atau bukan Draft.');
        }

        $action        = $this->request->getPost('submit_action') === 'lanjut' ? 'lanjut' : 'draft';
        $proposalModel = new ProposalModel();
        $dokModel      = new DokumenPendukungModel();
        $errors        = [];
        $uploadedProp  = null;
        $uploadedDocs  = [];

        $fileProposal = $this->request->getFile('file_proposal');
        if ($fileProposal && $fileProposal->getError() !== UPLOAD_ERR_NO_FILE) {
            $res = $this->storeUploadedPdf($fileProposal, 'proposal');
            if (!$res['ok']) {
                $errors[] = $res['error'];
            } else {
                $uploadedProp = $res;
            }
        }

        $filesPendukung = $this->request->getFileMultiple('dokumen_pendukung');
        if (is_array($filesPendukung)) {
            foreach ($filesPendukung as $f) {
                if (!$f || $f->getError() === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $res = $this->storeUploadedPdf($f, 'pendukung');
                if (!$res['ok']) {
                    $errors[] = $res['error'];
                } else {
                    $uploadedDocs[] = $res;
                }
            }
        }

        if (!empty($errors)) {
            // Bersihkan file fisik jika ada sebagian file yang terlanjur dipindah sebelum error
            if ($uploadedProp !== null && is_file(WRITEPATH . $uploadedProp['path'])) {
                @unlink(WRITEPATH . $uploadedProp['path']);
            }
            foreach ($uploadedDocs as $ud) {
                if (is_file(WRITEPATH . $ud['path'])) {
                    @unlink(WRITEPATH . $ud['path']);
                }
            }

            return redirect()->back()->with('errors', $errors);
        }

        if ($uploadedProp !== null) {
            $oldProposals = $proposalModel->where('id_pengajuan', $id)->findAll();
            $maxVersi     = 0;
            foreach ($oldProposals as $op) {
                $maxVersi = max($maxVersi, (int) ($op['versi_revisi'] ?? 0));
                $oldPath  = WRITEPATH . ltrim((string) ($op['file_proposal'] ?? ''), '/\\');
                if (!empty($op['file_proposal']) && is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
            $proposalModel->where('id_pengajuan', $id)->delete();
            $proposalModel->insert([
                'id_pengajuan'   => $id,
                'file_proposal'  => $uploadedProp['path'],
                'versi_revisi'   => $maxVersi > 0 ? $maxVersi + 1 : 1,
                'tanggal_unggah' => date('Y-m-d H:i:s'),
            ]);
        }

        foreach ($uploadedDocs as $res) {
            $dokModel->insert([
                'id_pengajuan'   => $id,
                'id_lpj'         => null,
                'nama_file'      => mb_substr($res['original_name'], 0, 200),
                'path_file'      => $res['path'],
                'ukuran_kb'      => $res['size_kb'],
                'tanggal_unggah' => date('Y-m-d H:i:s'),
            ]);
        }

        $existingProposal = $proposalModel->where('id_pengajuan', $id)->first();
        if ($action === 'lanjut' && !$existingProposal) {
            return redirect()->back()
                ->with('errors', ['File Proposal (PDF) wajib diunggah sebelum melanjutkan ke langkah berikutnya.']);
        }

        if ($action === 'lanjut') {
            $pengajuanModel->update($id, ['tahap_saat_ini' => 'Langkah 3: Ruangan']);
            return redirect()->to(base_url('pengaju/kegiatan/ruangan/' . $id))
                ->with('success', 'Dokumen berhasil disimpan. Lanjutkan ke Langkah 3: Ruangan (opsional).');
        }

        $pengajuanModel->update($id, ['tahap_saat_ini' => 'Langkah 2: Dokumen']);
        return redirect()->to(base_url('pengaju/kegiatan/dokumen/' . $id))
            ->with('success', 'Draft dokumen berhasil disimpan.');
    }

    /**
     * Hapus dokumen pendukung dari draft/revisi pengajuan.
     */
    public function hapusDokumen(int $idDokumen)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $dokModel = new DokumenPendukungModel();
        $dok      = $dokModel->find($idDokumen);
        if (!$dok) {
            return redirect()->back()->with('error', 'Dokumen tidak ditemukan.');
        }

        $pengajuan = (new PengajuanKegiatanModel())->find((int) $dok['id_pengajuan']);
        if (!$pengajuan || (int) $pengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return redirect()->to(base_url('pengaju/pengajuan'))->with('error', 'Akses ditolak.');
        }

        if (!in_array($pengajuan['status_pengajuan'], ['Draft', 'Perlu Revisi'], true)) {
            return redirect()->back()->with('error', 'Dokumen tidak dapat dihapus pada status ini.');
        }

        $fullPath = WRITEPATH . $dok['path_file'];
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
        $dokModel->delete($idDokumen);

        return redirect()->back()->with('success', 'Dokumen pendukung berhasil dihapus.');
    }

    /**
     * Hapus berkas proposal (PDF) saat masih berstatus Draft.
     */
    public function hapusProposal(int $idProposal)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $proposalModel = new ProposalModel();
        $proposal      = $proposalModel->find($idProposal);
        if (!$proposal) {
            return redirect()->back()->with('error', 'Berkas proposal tidak ditemukan.');
        }

        $pengajuan = (new PengajuanKegiatanModel())->find((int) $proposal['id_pengajuan']);
        if (!$pengajuan || (int) $pengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return redirect()->to(base_url('pengaju/pengajuan'))->with('error', 'Akses ditolak.');
        }

        if ($pengajuan['status_pengajuan'] !== 'Draft') {
            return redirect()->back()->with('error', 'Proposal yang sudah diajukan tidak dapat dihapus tanpa melalui mekanisme revisi.');
        }

        $allProposals = $proposalModel->where('id_pengajuan', (int) $pengajuan['id_pengajuan'])->findAll();
        foreach ($allProposals as $prop) {
            $fullPath = WRITEPATH . ltrim((string) ($prop['file_proposal'] ?? ''), '/\\');
            if (!empty($prop['file_proposal']) && is_file($fullPath)) {
                @unlink($fullPath);
            }
        }
        $proposalModel->where('id_pengajuan', (int) $pengajuan['id_pengajuan'])->delete();

        return redirect()->to(base_url('pengaju/kegiatan/dokumen/' . (int) $pengajuan['id_pengajuan']))
            ->with('success', 'Berkas proposal berhasil dihapus.');
    }

    /**
     * Halaman Langkah 3: Ruangan (opsional) (Layar 19).
     */
    public function ruangan(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Akun pengaju belum terhubung ke unit organisasi.');
        }

        $pengajuan = (new PengajuanKegiatanModel())->find($id);
        if (!$pengajuan || (int) $pengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return redirect()->to(base_url('pengaju/pengajuan'))
                ->with('error', 'Pengajuan tidak ditemukan atau bukan milik organisasi Anda.');
        }

        if ($pengajuan['status_pengajuan'] !== 'Draft') {
            return redirect()->to(base_url('pengaju/kegiatan/detail/' . $id));
        }

        $db       = \Config\Database::connect();
        $ruangans = $db->table('ruangan')->where('status_aktif', 'Aktif')->orderBy('nama_ruangan', 'ASC')->get()->getResultArray();

        // Peminjaman ruangan yang sudah disetujui milik organisasi ini dan belum terhubung ke pengajuan lain
        $existingPeminjamanList = $db->table('peminjaman_ruangan pr')
            ->select('pr.*, r.nama_ruangan, r.gedung_lokasi, p.id_organisasi')
            ->join('ruangan r', 'r.id_ruangan = pr.id_ruangan', 'left')
            ->join('pengguna p', 'p.id_pengguna = pr.id_pengaju', 'left')
            ->where('p.id_organisasi', $pengaju['id_organisasi'])
            ->where('pr.status_peminjaman', 'Disetujui')
            ->groupStart()
                ->where('pr.id_pengajuan IS NULL', null, false)
                ->orWhere('pr.id_pengajuan', $id)
            ->groupEnd()
            ->orderBy('pr.id_peminjaman', 'DESC')
            ->get()
            ->getResultArray();

        $linkedPeminjaman = $db->table('peminjaman_ruangan pr')
            ->select('pr.*, r.nama_ruangan, r.gedung_lokasi')
            ->join('ruangan r', 'r.id_ruangan = pr.id_ruangan', 'left')
            ->where('pr.id_pengajuan', $id)
            ->orderBy('pr.id_peminjaman', 'DESC')
            ->get()
            ->getRowArray();

        $savedState    = session()->get('wizard_ruangan_' . $id);
        $wizardMode    = 'skip';
        $wizardNewData = [
            'id_ruangan'     => '',
            'tanggal_pinjam' => $pengajuan['tanggal_kegiatan'],
            'waktu_mulai'    => '08:00',
            'waktu_selesai'  => '12:00',
            'jumlah_peserta' => '50',
            'keperluan'      => $pengajuan['nama_kegiatan'],
        ];

        if (is_array($savedState) && in_array($savedState['mode'] ?? '', ['skip', 'existing', 'new'], true)) {
            $wizardMode = $savedState['mode'];
            if (!empty($savedState['new_data']) && is_array($savedState['new_data'])) {
                $wizardNewData = array_merge($wizardNewData, $savedState['new_data']);
            }
        } elseif ($linkedPeminjaman) {
            if ($linkedPeminjaman['status_peminjaman'] === 'Disetujui') {
                $wizardMode = 'existing';
            } else {
                $wizardMode    = 'new';
                $wizardNewData = [
                    'id_ruangan'     => (string) $linkedPeminjaman['id_ruangan'],
                    'tanggal_pinjam' => (string) $linkedPeminjaman['tanggal_pinjam'],
                    'waktu_mulai'    => substr((string) $linkedPeminjaman['waktu_mulai'], 0, 5),
                    'waktu_selesai'  => substr((string) $linkedPeminjaman['waktu_selesai'], 0, 5),
                    'jumlah_peserta' => (string) $linkedPeminjaman['jumlah_peserta'],
                    'keperluan'      => (string) $linkedPeminjaman['keperluan'],
                ];
            }
        }

        return view('pengaju/ruangan', [
            'pengaju'                => $pengaju,
            'pengajuan'              => $pengajuan,
            'ruangans'               => $ruangans,
            'existingPeminjamanList' => $existingPeminjamanList,
            'linkedPeminjaman'       => $linkedPeminjaman,
            'wizardMode'             => $wizardMode,
            'wizardNewData'          => $wizardNewData,
        ]);
    }

    /**
     * Simpan Langkah 3: Kaitkan peminjaman ruangan, buat pengajuan ruangan, atau lewati.
     */
    public function simpanRuangan(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $pengajuanModel = new PengajuanKegiatanModel();
        $pengajuan      = $pengajuanModel->find($id);
        if (!$pengajuan || (int) $pengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi'] || $pengajuan['status_pengajuan'] !== 'Draft') {
            return redirect()->to(base_url('pengaju/pengajuan'))
                ->with('error', 'Pengajuan tidak valid atau bukan Draft.');
        }

        $action         = $this->request->getPost('submit_action') === 'lanjut' ? 'lanjut' : 'draft';
        $mode           = (string) $this->request->getPost('mode_ruangan'); // 'skip', 'existing', 'new'
        $peminjamanModel = new PeminjamanRuanganModel();
        if (!in_array($mode, ['skip', 'existing', 'new'], true)) {
            return redirect()->back()->withInput()->with('errors', ['Pilihan peminjaman ruangan tidak valid.']);
        }

        if ($mode === 'existing') {
            $idPeminjaman = (int) $this->request->getPost('existing_id_peminjaman');
            if ($idPeminjaman <= 0) {
                return redirect()->back()->with('errors', ['Pilih peminjaman ruangan yang sudah ada atau pilih opsi lainnya.']);
            }
            $db  = \Config\Database::connect();
            $row = $db->table('peminjaman_ruangan pr')
                ->select('pr.*, p.id_organisasi')
                ->join('pengguna p', 'p.id_pengguna = pr.id_pengaju', 'left')
                ->where('pr.id_peminjaman', $idPeminjaman)
                ->get()
                ->getRowArray();

            if (!$row || (int) $row['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
                return redirect()->back()->withInput()->with('errors', ['Data peminjaman ruangan tidak ditemukan.']);
            }
            if ($row['status_peminjaman'] !== 'Disetujui') {
                return redirect()->back()->withInput()->with('errors', ['Hanya peminjaman ruangan yang sudah berstatus Disetujui yang dapat dikaitkan sebagai peminjaman sebelumnya.']);
            }
            if ($row['id_pengajuan'] !== null && (int) $row['id_pengajuan'] !== $id) {
                return redirect()->back()->withInput()->with('errors', ['Peminjaman ruangan tersebut sudah terhubung ke pengajuan lain.']);
            }
            $alreadyLinked = $peminjamanModel->where('id_pengajuan', $id)->first();
            if ($alreadyLinked && (int) $alreadyLinked['id_peminjaman'] !== $idPeminjaman) {
                $peminjamanModel->update((int) $alreadyLinked['id_peminjaman'], ['id_pengajuan' => null]);
            }
            $peminjamanModel->update($idPeminjaman, ['id_pengajuan' => $id]);
            session()->set('wizard_ruangan_' . $id, ['mode' => 'existing']);
        } elseif ($mode === 'new') {
            $idRuangan     = (int) $this->request->getPost('id_ruangan');
            $tanggalPinjam = (string) $this->request->getPost('tanggal_pinjam');
            $waktuMulai    = (string) $this->request->getPost('waktu_mulai');
            $waktuSelesai  = (string) $this->request->getPost('waktu_selesai');
            $jumlahPeserta = (int) $this->request->getPost('jumlah_peserta');
            $keperluan     = trim((string) $this->request->getPost('keperluan'));

            if ($idRuangan <= 0 || $tanggalPinjam === '' || $waktuMulai === '' || $waktuSelesai === '') {
                return redirect()->back()->withInput()->with('errors', ['Lengkapi ruangan, tanggal, jam mulai, dan jam selesai.']);
            }
            if ($waktuSelesai <= $waktuMulai) {
                return redirect()->back()->withInput()->with('errors', ['Jam selesai harus lebih besar dari jam mulai.']);
            }
            if ($jumlahPeserta <= 0) {
                $jumlahPeserta = 30;
            }
            if ($keperluan === '') {
                $keperluan = $pengajuan['nama_kegiatan'];
            }

            if (!$this->validate(['tanggal_pinjam' => 'required|valid_date[Y-m-d]'])) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            // Simpan sebagai pengajuan peminjaman ruangan terhubung (tetap menunggu pemeriksaan Fakultas/Akademik, BR-06/BR-07)
            $existingLinked = $peminjamanModel->where('id_pengajuan', $id)->first();
            $validationError = $this->roomBookingValidationError(
                $idRuangan,
                $tanggalPinjam,
                $waktuMulai,
                $waktuSelesai,
                $jumlahPeserta,
                $existingLinked ? (int) $existingLinked['id_peminjaman'] : null
            );
            if ($validationError !== null) {
                return redirect()->back()->withInput()->with('errors', [$validationError]);
            }

            $dataPinjam     = [
                'id_ruangan'          => $idRuangan,
                'id_pengaju'          => (int) $pengaju['id_pengguna'],
                'id_pengajuan'        => $id,
                'tanggal_pinjam'      => $tanggalPinjam,
                'waktu_mulai'         => $waktuMulai,
                'waktu_selesai'       => $waktuSelesai,
                'jumlah_peserta'      => $jumlahPeserta,
                'keperluan'           => mb_substr($keperluan, 0, 255),
                'status_ketersediaan' => 'Belum Dicek',
                'status_peminjaman'   => 'Diajukan',
            ];

            if ($existingLinked) {
                $peminjamanModel->update((int) $existingLinked['id_peminjaman'], $dataPinjam);
            } else {
                $dataPinjam['kode_peminjaman'] = 'PJM-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(2)));
                $peminjamanModel->insert($dataPinjam);
                $newPjmId = (int) $peminjamanModel->getInsertID();
                $this->recordRiwayat(
                    (int) $pengaju['id_pengguna'],
                    'Diajukan',
                    'Diajukan',
                    'Mengajukan peminjaman ruangan dari wizard proposal',
                    null,
                    $newPjmId
                );
                $this->notifyRole(
                    3,
                    'Permohonan peminjaman ruangan baru (' . $dataPinjam['kode_peminjaman'] . ') untuk ' . $pengajuan['nama_kegiatan'] . '.',
                    null,
                    $newPjmId
                );
            }

            session()->set('wizard_ruangan_' . $id, [
                'mode'     => 'new',
                'new_data' => [
                    'id_ruangan'     => (string) $idRuangan,
                    'tanggal_pinjam' => $tanggalPinjam,
                    'waktu_mulai'    => substr($waktuMulai, 0, 5),
                    'waktu_selesai'  => substr($waktuSelesai, 0, 5),
                    'jumlah_peserta' => (string) $jumlahPeserta,
                    'keperluan'      => $keperluan,
                ],
            ]);
        } else {
            $alreadyLinked = $peminjamanModel->where('id_pengajuan', $id)->first();
            if ($alreadyLinked) {
                $peminjamanModel->update((int) $alreadyLinked['id_peminjaman'], ['id_pengajuan' => null]);
            }
            session()->set('wizard_ruangan_' . $id, ['mode' => 'skip']);
        }

        if ($action === 'lanjut') {
            $pengajuanModel->update($id, ['tahap_saat_ini' => 'Langkah 4: Review & Submit']);
            return redirect()->to(base_url('pengaju/kegiatan/review/' . $id));
        }

        $pengajuanModel->update($id, ['tahap_saat_ini' => 'Langkah 3: Ruangan']);
        return redirect()->to(base_url('pengaju/pengajuan?status=draft'))
            ->with('success', 'Draft informasi ruangan berhasil disimpan.');
    }

    /**
     * Halaman Langkah 4: Review & Submit (Layar 20).
     */
    public function review(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $pengajuan = (new PengajuanKegiatanModel())->find($id);
        if (!$pengajuan || (int) $pengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return redirect()->to(base_url('pengaju/pengajuan'))
                ->with('error', 'Pengajuan tidak ditemukan atau bukan milik organisasi Anda.');
        }

        if ($pengajuan['status_pengajuan'] !== 'Draft') {
            return redirect()->to(base_url('pengaju/kegiatan/detail/' . $id));
        }

        $db        = \Config\Database::connect();
        $rab       = $db->table('rab')->where('id_pengajuan', $id)->get()->getRowArray();
        $rabItems  = $rab ? $db->table('rab_item')->where('id_rab', $rab['id_rab'])->get()->getResultArray() : [];
        $proposal  = $db->table('proposal')->where('id_pengajuan', $id)->orderBy('versi_revisi', 'DESC')->get()->getRowArray();
        $pendukung = $db->table('dokumen_pendukung')->where('id_pengajuan', $id)->where('id_lpj IS NULL', null, false)->get()->getResultArray();
        $ruangan   = $db->table('peminjaman_ruangan pr')
            ->select('pr.*, r.nama_ruangan, r.gedung_lokasi')
            ->join('ruangan r', 'r.id_ruangan = pr.id_ruangan', 'left')
            ->where('pr.id_pengajuan', $id)
            ->get()
            ->getRowArray();

        return view('pengaju/review', [
            'pengaju'        => $pengaju,
            'pengajuan'      => $pengajuan,
            'rab'            => $rab,
            'rabItems'       => $rabItems,
            'proposal'       => $proposal,
            'pendukung'      => $pendukung,
            'ruangan'        => $ruangan,
            'jalurPemeriksa' => $this->getJalurPemeriksa($pengaju),
        ]);
    }

    /**
     * Final Submit pengajuan proposal (Layar 20 -> Layar 21).
     */
    public function submit(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $pengajuanModel = new PengajuanKegiatanModel();
        $pengajuan      = $pengajuanModel->find($id);
        if (!$pengajuan || (int) $pengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return redirect()->to(base_url('pengaju/pengajuan'))
                ->with('error', 'Pengajuan tidak ditemukan atau bukan milik organisasi Anda.');
        }

        if ($pengajuan['status_pengajuan'] !== 'Draft') {
            return redirect()->to(base_url('pengaju/kegiatan/detail/' . $id));
        }

        // Validasi kelengkapan wajib sebelum submit (UC-03 Alur Alternatif A2)
        $db       = \Config\Database::connect();
        $rab      = $db->table('rab')->where('id_pengajuan', $id)->get()->getRowArray();
        $proposal = $db->table('proposal')->where('id_pengajuan', $id)->get()->getRowArray();
        $errors   = [];

        if (empty($pengajuan['nama_kegiatan']) || empty($pengajuan['tanggal_kegiatan']) || empty($pengajuan['lokasi_kegiatan'])) {
            $errors[] = 'Informasi kegiatan (nama, tanggal, lokasi) belum lengkap.';
        }
        if (empty($pengajuan['deskripsi_konsep'])) {
            $errors[] = 'Deskripsi/konsep kegiatan wajib diisi.';
        }
        if (!$proposal) {
            $errors[] = 'File Proposal (PDF) wajib diunggah pada Langkah 2: Dokumen.';
        }

        if (!empty($errors)) {
            return redirect()->to(base_url('pengaju/kegiatan/review/' . $id))
                ->with('errors', $errors);
        }

        $examiner = $this->getInitialProposalExaminer($pengaju);

        $db->transStart();
        $pengajuanModel->update($id, [
            'status_pengajuan' => 'Diajukan',
            'tahap_saat_ini'   => $examiner['tahap'],
            'waktu_submit'     => date('Y-m-d H:i:s'),
        ]);

        $this->recordRiwayat(
            (int) $pengaju['id_pengguna'],
            'Diajukan',
            'Diajukan',
            ($pengaju['nama_organisasi'] ?? 'Pengaju') . ' — Submit pengajuan (diteruskan ke ' . $examiner['label'] . ')',
            $id,
            null
        );

        $this->notifyRole(
            $examiner['role_id'],
            'Pengajuan proposal baru "' . $pengajuan['nama_kegiatan'] . '" (' . $pengajuan['kode_pengajuan'] . ') menunggu pemeriksaan ' . $examiner['label'] . '.',
            $id,
            null
        );
        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('errors', ['Gagal mengirim pengajuan. Silakan coba lagi.']);
        }

        return view('pengaju/konfirmasi_pengajuan', [
            'pengaju'        => $pengaju,
            'pengajuan'      => $pengajuanModel->find($id),
            'jalurPemeriksa' => $this->getJalurPemeriksa($pengaju),
            'isRevisi'       => false,
        ]);
    }

    /**
     * Detail & Tracking Pengajuan (Layar 24, 28, 30).
     */
    public function detail(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $pengajuan = (new PengajuanKegiatanModel())->find($id);
        if (!$pengajuan || (int) $pengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return redirect()->to(base_url('pengaju/pengajuan'))
                ->with('error', 'Pengajuan tidak ditemukan atau bukan milik organisasi Anda.');
        }

        $db = \Config\Database::connect();
        $rab       = $db->table('rab')->where('id_pengajuan', $id)->get()->getRowArray();
        $rabItems  = $rab ? $db->table('rab_item')->where('id_rab', $rab['id_rab'])->get()->getResultArray() : [];
        $proposal  = $db->table('proposal')->where('id_pengajuan', $id)->orderBy('versi_revisi', 'DESC')->get()->getRowArray();
        $pendukung = $db->table('dokumen_pendukung')->where('id_pengajuan', $id)->where('id_lpj IS NULL', null, false)->get()->getResultArray();
        $ruangan   = $db->table('peminjaman_ruangan pr')
            ->select('pr.*, r.nama_ruangan, r.gedung_lokasi')
            ->join('ruangan r', 'r.id_ruangan = pr.id_ruangan', 'left')
            ->where('pr.id_pengajuan', $id)
            ->get()
            ->getRowArray();
        $dana      = $db->table('pengajuan_dana')->where('id_pengajuan', $id)->orderBy('id_dana', 'DESC')->get()->getRowArray();
        $lpj       = $db->table('lpj')->where('id_pengajuan', $id)->orderBy('versi_revisi', 'DESC')->get()->getRowArray();

        $latestKeputusan = $db->table('keputusan k')
            ->select('k.*, p.nama AS nama_pemeriksa, r.nama_role AS role_pemeriksa')
            ->join('pengguna p', 'p.id_pengguna = k.id_pemeriksa', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('k.id_pengajuan', $id)
            ->where('k.objek_pemeriksaan', 'Proposal')
            ->orderBy('k.waktu_keputusan', 'DESC')
            ->get()
            ->getRowArray();

        $riwayat = $db->table('riwayat_status rs')
            ->select('rs.*, p.nama AS nama_pelaku, r.nama_role AS role_pelaku')
            ->join('pengguna p', 'p.id_pengguna = rs.id_pelaku', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('rs.id_pengajuan', $id)
            ->orderBy('rs.waktu', 'DESC')
            ->orderBy('rs.id_riwayat', 'DESC')
            ->get()
            ->getResultArray();

        $riwayatPeminjaman = [];
        if ($ruangan && !empty($ruangan['id_peminjaman'])) {
            $riwayatPeminjaman = $db->table('riwayat_status rs')
                ->select('rs.*, p.nama AS nama_pelaku, r.nama_role AS role_pelaku')
                ->join('pengguna p', 'p.id_pengguna = rs.id_pelaku', 'left')
                ->join('role r', 'r.id_role = p.id_role', 'left')
                ->where('rs.id_peminjaman', (int) $ruangan['id_peminjaman'])
                ->groupStart()
                    ->where('rs.id_pengajuan IS NULL', null, false)
                    ->orWhere('rs.id_pengajuan <>', $id)
                ->groupEnd()
                ->orderBy('rs.waktu', 'DESC')
                ->orderBy('rs.id_riwayat', 'DESC')
                ->get()
                ->getResultArray();
        }

        return view('pengaju/detail_tracking', [
            'pengaju'           => $pengaju,
            'pengajuan'         => $pengajuan,
            'rab'               => $rab,
            'rabItems'          => $rabItems,
            'proposal'          => $proposal,
            'pendukung'         => $pendukung,
            'ruangan'           => $ruangan,
            'dana'              => $dana,
            'lpj'               => $lpj,
            'latestKeputusan'   => $latestKeputusan,
            'riwayat'           => $riwayat,
            'riwayatPeminjaman' => $riwayatPeminjaman,
            'jalurPemeriksa'    => $this->getJalurPemeriksa($pengaju),
        ]);
    }

    /**
     * Halaman Revisi & Ajukan Kembali (UC-05 — Layar 29).
     */
    public function revisi(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $pengajuan = (new PengajuanKegiatanModel())->find($id);
        if (!$pengajuan || (int) $pengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return redirect()->to(base_url('pengaju/pengajuan'))
                ->with('error', 'Pengajuan tidak ditemukan atau bukan milik organisasi Anda.');
        }

        if ($pengajuan['status_pengajuan'] !== 'Perlu Revisi') {
            return redirect()->to(base_url('pengaju/kegiatan/detail/' . $id))
                ->with('error', 'Pengajuan ini tidak berstatus Perlu Revisi.');
        }

        $db        = \Config\Database::connect();
        $rab       = $db->table('rab')->where('id_pengajuan', $id)->get()->getRowArray();
        $rabItems  = $rab ? $db->table('rab_item')->where('id_rab', $rab['id_rab'])->get()->getResultArray() : [];
        $proposal  = $db->table('proposal')->where('id_pengajuan', $id)->orderBy('versi_revisi', 'DESC')->get()->getRowArray();
        $pendukung = $db->table('dokumen_pendukung')->where('id_pengajuan', $id)->where('id_lpj IS NULL', null, false)->get()->getResultArray();

        $catatanRevisi = $db->table('keputusan k')
            ->select('k.*, p.nama AS nama_pemeriksa, p.id_role AS role_id_pemeriksa, r.nama_role AS role_pemeriksa')
            ->join('pengguna p', 'p.id_pengguna = k.id_pemeriksa', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('k.id_pengajuan', $id)
            ->where('k.objek_pemeriksaan', 'Proposal')
            ->where('k.keputusan', 'Revisi')
            ->orderBy('k.waktu_keputusan', 'DESC')
            ->get()
            ->getRowArray();

        $targetPemeriksa = $catatanRevisi['role_pemeriksa'] ?? ($pengajuan['tahap_saat_ini'] ?: $this->getInitialProposalExaminer($pengaju)['label']);

        return view('pengaju/revisi_pengajuan', [
            'pengaju'         => $pengaju,
            'pengajuan'       => $pengajuan,
            'rab'             => $rab,
            'rabItems'        => $rabItems,
            'proposal'        => $proposal,
            'pendukung'       => $pendukung,
            'catatanRevisi'   => $catatanRevisi,
            'targetPemeriksa' => $targetPemeriksa,
        ]);
    }

    /**
     * Proses simpan draft revisi atau ajukan kembali (UC-05).
     */
    public function simpanRevisi(int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $pengajuanModel = new PengajuanKegiatanModel();
        $pengajuan      = $pengajuanModel->find($id);
        if (!$pengajuan || (int) $pengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return redirect()->to(base_url('pengaju/pengajuan'))
                ->with('error', 'Pengajuan tidak ditemukan.');
        }

        if ($pengajuan['status_pengajuan'] !== 'Perlu Revisi') {
            return redirect()->to(base_url('pengaju/kegiatan/detail/' . $id))
                ->with('error', 'Pengajuan tidak dalam status Perlu Revisi.');
        }

        $action = $this->request->getPost('submit_action') === 'ajukan' ? 'ajukan' : 'draft';

        // Validasi info kegiatan & RAB
        $rules = [
            'nama_kegiatan'    => 'required|min_length[3]|max_length[200]',
            'tanggal_kegiatan' => 'required|valid_date[Y-m-d]',
            'lokasi_kegiatan'  => 'required|max_length[200]',
            'deskripsi_konsep' => 'required',
        ];
        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        [$items, $totalAnggaran, $rabErrors] = $this->parseRabInput($action === 'ajukan');
        if (!empty($rabErrors)) {
            return redirect()->back()->withInput()->with('errors', $rabErrors);
        }

        $proposalModel = new ProposalModel();
        $dokModel      = new DokumenPendukungModel();
        $rabModel      = new RabModel();
        $rabItemModel  = new RabItemModel();
        $uploadErrors  = [];

        $fileProposal = $this->request->getFile('file_proposal');
        if ($fileProposal && $fileProposal->getError() !== UPLOAD_ERR_NO_FILE) {
            $res = $this->storeUploadedPdf($fileProposal, 'proposal');
            if (!$res['ok']) {
                $uploadErrors[] = $res['error'];
            } else {
                $latest = $proposalModel->where('id_pengajuan', $id)->orderBy('versi_revisi', 'DESC')->first();
                $versi  = $latest ? ((int) $latest['versi_revisi'] + 1) : 1;
                $proposalModel->insert([
                    'id_pengajuan'   => $id,
                    'file_proposal'  => $res['path'],
                    'versi_revisi'   => $versi,
                    'tanggal_unggah' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $filesPendukung = $this->request->getFileMultiple('dokumen_pendukung');
        if (is_array($filesPendukung)) {
            foreach ($filesPendukung as $f) {
                if (!$f || $f->getError() === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $res = $this->storeUploadedPdf($f, 'pendukung');
                if (!$res['ok']) {
                    $uploadErrors[] = $res['error'];
                } else {
                    $dokModel->insert([
                        'id_pengajuan'   => $id,
                        'id_lpj'         => null,
                        'nama_file'      => mb_substr($res['original_name'], 0, 200),
                        'path_file'      => $res['path'],
                        'ukuran_kb'      => $res['size_kb'],
                        'tanggal_unggah' => date('Y-m-d H:i:s'),
                    ]);
                }
            }
        }

        if (!empty($uploadErrors)) {
            return redirect()->back()->withInput()->with('errors', $uploadErrors);
        }

        $existingProposal = $proposalModel->where('id_pengajuan', $id)->first();
        if ($action === 'ajukan' && !$existingProposal) {
            return redirect()->back()->withInput()->with('errors', ['Proposal (PDF) wajib tersedia sebelum mengajukan kembali.']);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $updatePengajuan = [
            'nama_kegiatan'    => trim((string) $this->request->getPost('nama_kegiatan')),
            'tanggal_kegiatan' => $this->request->getPost('tanggal_kegiatan'),
            'lokasi_kegiatan'  => trim((string) $this->request->getPost('lokasi_kegiatan')),
            'deskripsi_konsep' => trim((string) $this->request->getPost('deskripsi_konsep')),
        ];

        // Tentukan pemeriksa yang meminta revisi terakhir (BR-05)
        $lastRevisi = $db->table('keputusan k')
            ->select('p.id_role, r.nama_role')
            ->join('pengguna p', 'p.id_pengguna = k.id_pemeriksa', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('k.id_pengajuan', $id)
            ->where('k.objek_pemeriksaan', 'Proposal')
            ->where('k.keputusan', 'Revisi')
            ->orderBy('k.waktu_keputusan', 'DESC')
            ->get()
            ->getRowArray();

        $fallbackExaminer = $this->getInitialProposalExaminer($pengaju);
        $targetRoleId     = $lastRevisi ? (int) $lastRevisi['id_role'] : $fallbackExaminer['role_id'];
        $targetTahap      = PemeriksaWorkflow::stageForRole($targetRoleId) ?? $fallbackExaminer['tahap'];

        if ($action === 'ajukan') {
            $updatePengajuan['status_pengajuan'] = 'Diajukan';
            $updatePengajuan['tahap_saat_ini']   = $targetTahap;
            $updatePengajuan['waktu_submit']     = date('Y-m-d H:i:s');
        }

        $pengajuanModel->update($id, $updatePengajuan);

        $existingRab = $rabModel->where('id_pengajuan', $id)->first();
        if ($existingRab) {
            $idRab = (int) $existingRab['id_rab'];
            $rabModel->update($idRab, ['total_anggaran' => $totalAnggaran]);
            $rabItemModel->where('id_rab', $idRab)->delete();
        } else {
            $rabModel->insert([
                'id_pengajuan'      => $id,
                'total_anggaran'    => $totalAnggaran,
                'status_kesesuaian' => 'Belum Diperiksa',
            ]);
            $idRab = (int) $rabModel->getInsertID();
        }
        foreach ($items as $item) {
            $item['id_rab'] = $idRab;
            $rabItemModel->insert($item);
        }

        if ($action === 'ajukan') {
            $this->recordRiwayat(
                (int) $pengaju['id_pengguna'],
                $targetTahap,
                'Diajukan',
                ($pengaju['nama_organisasi'] ?? 'Pengaju') . ' — Mengajukan kembali revisi ke ' . $targetTahap,
                $id,
                null
            );
            $this->notifyRole(
                $targetRoleId,
                'Revisi proposal "' . $updatePengajuan['nama_kegiatan'] . '" (' . $pengajuan['kode_pengajuan'] . ') telah diajukan kembali.',
                $id,
                null
            );
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('errors', ['Gagal menyimpan revisi ke database.']);
        }

        if ($action === 'ajukan') {
            return view('pengaju/konfirmasi_pengajuan', [
                'pengaju'        => $pengaju,
                'pengajuan'      => $pengajuanModel->find($id),
                'jalurPemeriksa' => $this->getJalurPemeriksa($pengaju),
                'isRevisi'       => true,
            ]);
        }

        return redirect()->to(base_url('pengaju/pengajuan?status=revisi'))
            ->with('success', 'Draft revisi berhasil disimpan.');
    }

    /**
     * Unduh template Proposal atau LPJ (PDF).
     */
    public function template(string $jenis)
    {
        if ($jenis === 'lpj') {
            $docxPath = WRITEPATH . 'templates/TEMPLATE_LPJ.docx';
            if (is_file($docxPath)) {
                return $this->response->download($docxPath, null)->setFileName('TEMPLATE_LPJ.docx');
            }
        }

        $isLpj   = $jenis === 'lpj';
        $title   = $isLpj ? 'TEMPLATE LAPORAN PERTANGGUNGJAWABAN (LPJ) KEGIATAN' : 'TEMPLATE PROPOSAL KEGIATAN ORGANISASI MAHASISWA';
        $lines   = $isLpj
            ? [
                'SI-KEMA UIN SUNAN AMPEL SURABAYA',
                $title,
                '1. Halaman Sampul & Identitas Kegiatan',
                '2. Latar Belakang & Tujuan Pelaksanaan',
                '3. Realisasi Susunan Acara & Peserta',
                '4. Realisasi Anggaran Biaya (RAB) + Lampiran Nota/Kuitansi',
                '5. Dokumentasi Foto Kegiatan & Penutup',
            ]
            : [
                'SI-KEMA UIN SUNAN AMPEL SURABAYA',
                $title,
                '1. Nama & Tema Kegiatan',
                '2. Latar Belakang, Tujuan & Sasaran Peserta',
                '3. Waktu, Tempat & Susunan Acara',
                '4. Rencana Anggaran Biaya (RAB)',
                '5. Susunan Panitia & Penutup',
            ];

        $pdf = $this->buildSimplePdf($lines);
        $filename = $isLpj ? 'Template_LPJ_SIKEMA_UINSA.pdf' : 'Template_Proposal_SIKEMA_UINSA.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($pdf);
    }

    /**
     * Unduh berkas milik organisasi pengaju secara aman.
     */
    public function berkas(string $type, int $id)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $db           = \Config\Database::connect();
        $relativePath = null;
        $downloadName = 'dokumen.pdf';

        if ($type === 'proposal') {
            $row = $db->table('proposal pr')
                ->select('pr.file_proposal, pk.id_organisasi, pk.kode_pengajuan')
                ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = pr.id_pengajuan', 'inner')
                ->where('pr.id_proposal', $id)
                ->get()
                ->getRowArray();
            if ($row && (int) $row['id_organisasi'] === (int) $pengaju['id_organisasi']) {
                $relativePath = $row['file_proposal'];
                $downloadName = 'Proposal_' . $row['kode_pengajuan'] . '.pdf';
            }
        } elseif ($type === 'pendukung') {
            $row = $db->table('dokumen_pendukung dp')
                ->select('dp.path_file, dp.nama_file, pk.id_organisasi')
                ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = dp.id_pengajuan', 'inner')
                ->where('dp.id_dokumen', $id)
                ->get()
                ->getRowArray();
            if ($row && (int) $row['id_organisasi'] === (int) $pengaju['id_organisasi']) {
                $relativePath = $row['path_file'];
                $downloadName = $row['nama_file'] ?: 'dokumen_pendukung.pdf';
            }
        } elseif ($type === 'lpj') {
            $row = $db->table('lpj l')
                ->select('l.file_lpj, pk.id_organisasi, pk.kode_pengajuan')
                ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = l.id_pengajuan', 'inner')
                ->where('l.id_lpj', $id)
                ->get()
                ->getRowArray();
            if ($row && (int) $row['id_organisasi'] === (int) $pengaju['id_organisasi']) {
                $relativePath = $row['file_lpj'];
                $downloadName = 'LPJ_' . $row['kode_pengajuan'] . '.pdf';
            }
        } elseif ($type === 'nodin-sk') {
            $row = $db->table('nodin_sk ns')
                ->select('ns.file_dokumen, ns.nomor_dokumen, pk.id_organisasi AS pk_org, pg.id_organisasi AS pjm_org')
                ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = ns.id_pengajuan', 'left')
                ->join('peminjaman_ruangan pm', 'pm.id_peminjaman = ns.id_peminjaman', 'left')
                ->join('pengguna pg', 'pg.id_pengguna = pm.id_pengaju', 'left')
                ->where('ns.id_dokumen_admin', $id)
                ->get()
                ->getRowArray();
            $orgMatch = $row && (
                (int) ($row['pk_org'] ?? 0) === (int) $pengaju['id_organisasi']
                || (int) ($row['pjm_org'] ?? 0) === (int) $pengaju['id_organisasi']
            );
            if ($orgMatch) {
                $relativePath = $row['file_dokumen'];
                $downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $row['nomor_dokumen']) . '.pdf';
            }
        }

        if ($relativePath === null) {
            if ($this->request->getGet('mode') === 'preview') {
                return $this->response->setStatusCode(403)
                    ->setContentType('text/plain', 'UTF-8')
                    ->setBody('Berkas tidak ditemukan atau Anda tidak memiliki hak akses.');
            }
            return redirect()->back()->with('error', 'Berkas tidak ditemukan atau akses ditolak.');
        }

        $uploadRoot = realpath(WRITEPATH . 'uploads');
        $fullPath = realpath(WRITEPATH . ltrim($relativePath, '/\\'));
        $prefix = $uploadRoot ? $uploadRoot . DIRECTORY_SEPARATOR : '';
        if (!$uploadRoot || !$fullPath || !is_file($fullPath)
            || strncasecmp($fullPath, $prefix, strlen($prefix)) !== 0
        ) {
            if ($this->request->getGet('mode') === 'preview') {
                return $this->response->setStatusCode(404)
                    ->setContentType('text/plain', 'UTF-8')
                    ->setBody('File fisik berkas tidak ditemukan di penyimpanan server.');
            }
            return redirect()->back()->with('error', 'File fisik berkas belum tersedia atau akses ditolak.');
        }

        if ($this->request->getGet('mode') === 'preview') {
            $ext  = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'pdf'  => 'application/pdf',
                'jpg', 'jpeg' => 'image/jpeg',
                'png'  => 'image/png',
                default => null,
            };
            if ($mime === 'application/pdf') {
                $fileSize = (int) filesize($fullPath);
                $fh       = @fopen($fullPath, 'rb');
                $magic    = $fh ? fread($fh, 5) : '';
                if ($fh) {
                    fclose($fh);
                }
                if ($fileSize <= 0 || $magic !== '%PDF-') {
                    return $this->response->setStatusCode(422)
                        ->setContentType('text/plain', 'UTF-8')
                        ->setBody('File bukan PDF yang valid atau rusak sehingga tidak dapat dibaca.');
                }

                $safeName = str_replace('"', '', $downloadName);
                $rangeHeader = $this->request->getHeaderLine('Range');
                if ($rangeHeader !== '' && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $m)) {
                    $start = $m[1] !== '' ? (int) $m[1] : 0;
                    $end   = $m[2] !== '' ? (int) $m[2] : ($fileSize - 1);
                    if ($m[1] === '' && $m[2] !== '') {
                        $suffixLen = (int) $m[2];
                        $start     = max(0, $fileSize - $suffixLen);
                        $end       = $fileSize - 1;
                    }
                    $end = min($end, $fileSize - 1);
                    if ($start > $end || $start >= $fileSize) {
                        return $this->response->setStatusCode(416)
                            ->setHeader('Content-Range', 'bytes */' . $fileSize);
                    }
                    $length = $end - $start + 1;
                    $fp     = fopen($fullPath, 'rb');
                    fseek($fp, $start);
                    $chunk = fread($fp, $length);
                    fclose($fp);

                    return $this->response->setStatusCode(206)
                        ->setHeader('Content-Type', 'application/pdf')
                        ->setHeader('Content-Disposition', 'inline; filename="' . $safeName . '"')
                        ->setHeader('Accept-Ranges', 'bytes')
                        ->setHeader('Content-Range', 'bytes ' . $start . '-' . $end . '/' . $fileSize)
                        ->setHeader('Content-Length', (string) $length)
                        ->setHeader('Cache-Control', 'private, max-age=0, must-revalidate')
                        ->setBody((string) $chunk);
                }

                return $this->response->setStatusCode(200)
                    ->setHeader('Content-Type', 'application/pdf')
                    ->setHeader('Content-Disposition', 'inline; filename="' . $safeName . '"')
                    ->setHeader('Accept-Ranges', 'bytes')
                    ->setHeader('Content-Length', (string) $fileSize)
                    ->setHeader('Cache-Control', 'private, max-age=0, must-revalidate')
                    ->setBody((string) file_get_contents($fullPath));
            }
            if ($mime !== null) {
                return $this->response
                    ->setHeader('Content-Type', $mime)
                    ->setHeader('Content-Disposition', 'inline; filename="' . str_replace('"', '', $downloadName) . '"')
                    ->setHeader('Content-Length', (string) filesize($fullPath))
                    ->setBody((string) file_get_contents($fullPath));
            }
        }

        return $this->response->download($fullPath, null)->setFileName($downloadName);
    }

    /**
     * Parse dan validasi input RAB di server.
     *
     * @return array{0: list<array>, 1: float, 2: list<string>}
     */
    private function parseRabInput(bool $requireNonEmpty): array
    {
        $uraianList = (array) $this->request->getPost('rab_uraian');
        $jumlahList = (array) $this->request->getPost('rab_jumlah');
        $hargaList  = (array) $this->request->getPost('rab_harga');

        $items         = [];
        $totalAnggaran = 0.0;
        $rabErrors     = [];

        $count = max(count($uraianList), count($jumlahList), count($hargaList));
        for ($i = 0; $i < $count; $i++) {
            $uraian = trim((string) ($uraianList[$i] ?? ''));
            $jmlRaw = trim((string) ($jumlahList[$i] ?? ''));
            $hrgRaw = trim((string) ($hargaList[$i] ?? ''));

            if ($uraian === '' && $jmlRaw === '' && $hrgRaw === '') {
                continue;
            }

            if ($uraian === '') {
                if ($requireNonEmpty) {
                    $rabErrors[] = 'Uraian item RAB baris ke-' . ($i + 1) . ' wajib diisi.';
                }
                continue;
            }

            $jumlah = (int) $jmlRaw;
            $harga  = (float) $hrgRaw;

            if ($jumlah <= 0) {
                $rabErrors[] = 'Jumlah item "' . $uraian . '" harus lebih dari 0.';
                continue;
            }
            if ($harga < 0) {
                $rabErrors[] = 'Harga satuan item "' . $uraian . '" tidak boleh negatif.';
                continue;
            }

            $subtotal       = round($jumlah * $harga, 2);
            $totalAnggaran += $subtotal;

            $items[] = [
                'uraian_item'  => mb_substr($uraian, 0, 200),
                'jumlah'       => $jumlah,
                'harga_satuan' => $harga,
                'subtotal'     => $subtotal,
            ];
        }

        if ($requireNonEmpty) {
            if (empty($items)) {
                $rabErrors[] = 'Minimal harus ada 1 item rincian RAB untuk melanjutkan.';
            } elseif ($totalAnggaran <= 0) {
                $rabErrors[] = 'Total RAB harus lebih dari Rp 0 untuk melanjutkan.';
            }
        }

        return [$items, $totalAnggaran, $rabErrors];
    }

    /**
     * Ambil Nota Dinas dari peminjaman ruangan yang terkait langsung dengan pengajuan.
     */
    private function getRelatedNodinRuangan(int $idPengajuan): ?array
    {
        $db = \Config\Database::connect();
        return $db->table('nodin_sk ns')
            ->select('ns.*, pr.kode_peminjaman, r.nama_ruangan')
            ->join('peminjaman_ruangan pr', 'pr.id_peminjaman = ns.id_peminjaman', 'inner')
            ->join('ruangan r', 'r.id_ruangan = pr.id_ruangan', 'left')
            ->where('ns.jenis_dokumen', 'Nota Dinas')
            ->where('pr.id_pengajuan', $idPengajuan)
            ->orderBy('ns.tanggal_terbit', 'DESC')
            ->get()
            ->getRowArray();
    }

    /**
     * Bangun file PDF sederhana yang valid untuk template unduhan.
     *
     * @param list<string> $lines
     */
    private function buildSimplePdf(array $lines): string
    {
        $textOps = "BT\n/F1 12 Tf\n50 760 Td\n18 TL\n";
        foreach ($lines as $idx => $line) {
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $textOps .= $idx === 0 ? "({$safe}) Tj\n" : "T* ({$safe}) Tj\n";
        }
        $textOps .= "ET\n";

        $objects   = [];
        $objects[] = "1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n";
        $objects[] = "2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n";
        $objects[] = "3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >> endobj\n";
        $objects[] = "4 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n";
        $objects[] = "5 0 obj << /Length " . strlen($textOps) . " >> stream\n{$textOps}endstream\nendobj\n";

        $pdf     = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= $obj;
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer << /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }
}
