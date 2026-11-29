<?php

namespace App\Controllers\Pengaju;

use App\Models\DokumenPendukungModel;
use App\Models\LpjModel;

class LpjController extends BasePengajuController
{
    /**
     * Daftar LPJ organisasi (Layar 32, 33).
     */
    public function index()
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Akun pengaju belum terhubung ke unit organisasi.');
        }

        $statusFilter = strtolower(trim((string) $this->request->getGet('status')));
        if ($statusFilter === 'disetujui') {
            $statusFilter = 'selesai';
        }
        $statusFilter = in_array($statusFilter, ['belum', 'diproses', 'revisi', 'selesai', 'ditolak'], true)
            ? $statusFilter
            : 'semua';
        $search = trim((string) $this->request->getGet('q'));
        $db           = \Config\Database::connect();
        $verifikator  = $this->getLpjExaminer($pengaju);

        // Kegiatan yang sudah disetujui (memenuhi syarat untuk melihat/mengunggah LPJ)
        $kegiatanBuilder = $db->table('pengajuan_kegiatan pk')
            ->select('pk.*')
            ->where('pk.id_organisasi', $pengaju['id_organisasi'])
            ->whereIn('pk.status_pengajuan', ['Disetujui', 'Selesai']);
        if ($search !== '') {
            $kegiatanBuilder->groupStart()
                ->like('pk.nama_kegiatan', $search)
                ->orLike('pk.kode_pengajuan', $search)
                ->groupEnd();
        }
        $kegiatanRows = $kegiatanBuilder
            ->orderBy('pk.id_pengajuan', 'DESC')
            ->get()
            ->getResultArray();

        $lpjByPengajuan = [];
        $lpjRows        = $db->table('lpj l')
            ->select('l.*, pk.id_organisasi')
            ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = l.id_pengajuan', 'inner')
            ->where('pk.id_organisasi', $pengaju['id_organisasi'])
            ->orderBy('l.versi_revisi', 'DESC')
            ->orderBy('l.id_lpj', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($lpjRows as $l) {
            $pid = (int) $l['id_pengajuan'];
            if (!isset($lpjByPengajuan[$pid])) {
                $lpjByPengajuan[$pid] = $l;
            }
        }

        $projectIds = array_map('intval', array_column($kegiatanRows, 'id_pengajuan'));
        $nodinRows   = [];
        if (!empty($projectIds)) {
            $nodinRows = $db->table('nodin_sk ns')
                ->select('ns.id_pengajuan, pr.id_pengajuan AS room_pengajuan')
                ->join('peminjaman_ruangan pr', 'pr.id_peminjaman = ns.id_peminjaman', 'left')
                ->whereIn('ns.jenis_dokumen', ['Nota Dinas', 'SK'])
                ->groupStart()
                    ->whereIn('ns.id_pengajuan', $projectIds)
                    ->orWhereIn('pr.id_pengajuan', $projectIds)
                ->groupEnd()
                ->get()
                ->getResultArray();
        }
        $hasNodin  = [];
        foreach ($nodinRows as $n) {
            $idPengajuan = (int) ($n['id_pengajuan'] ?: $n['room_pengajuan']);
            if ($idPengajuan > 0) {
                $hasNodin[$idPengajuan] = true;
            }
        }

        $danaRows = $db->table('pengajuan_dana')->where('status_pencairan', 'Cair')->get()->getResultArray();
        $hasCair  = [];
        foreach ($danaRows as $d) {
            $hasCair[(int) $d['id_pengajuan']] = true;
        }

        $items = [];
        foreach ($kegiatanRows as $k) {
            $pid = (int) $k['id_pengajuan'];
            $lpj = $lpjByPengajuan[$pid] ?? null;

            $readyForLpj = $lpj !== null
                || in_array($k['tahap_saat_ini'], ['Pelaksanaan', 'LPJ', 'Selesai'], true)
                || isset($hasNodin[$pid])
                || isset($hasCair[$pid]);

            if (!$readyForLpj) {
                continue;
            }

            if ($lpj === null) {
                $displayStatus = 'Menunggu LPJ';
                $filterKey     = 'belum';
            } elseif ($lpj['status_verifikasi'] === 'Perlu Revisi') {
                $displayStatus = 'Perlu Revisi';
                $filterKey     = 'revisi';
            } elseif ($lpj['status_verifikasi'] === 'Disetujui') {
                $displayStatus = 'Disetujui';
                $filterKey     = 'selesai';
            } elseif ($lpj['status_verifikasi'] === 'Ditolak') {
                $displayStatus = 'Ditolak';
                $filterKey     = 'ditolak';
            } else {
                $displayStatus = $lpj['status_verifikasi'];
                $filterKey     = 'diproses';
            }

            $items[] = [
                'pengajuan'      => $k,
                'lpj'            => $lpj,
                'verifikator'    => $verifikator['label'],
                'display_status' => $displayStatus,
                'filter_key'     => $filterKey,
            ];
        }

        $filtered = array_values(array_filter($items, static function (array $it) use ($statusFilter): bool {
            return match ($statusFilter) {
                'belum'     => $it['filter_key'] === 'belum',
                'revisi'    => $it['filter_key'] === 'revisi',
                'diproses'  => $it['filter_key'] === 'diproses',
                'selesai'   => $it['filter_key'] === 'selesai',
                'ditolak'   => $it['filter_key'] === 'ditolak',
                default     => true,
            };
        }));

        return view('pengaju/lpj/index', [
            'pengaju'      => $pengaju,
            'items'        => $filtered,
            'statusFilter' => $statusFilter,
            'search'       => $search,
        ]);
    }

    /**
     * Form Unggah LPJ atau Unggah Ulang LPJ Revisi (Layar 34, 35, 37).
     */
    public function unggah(int $idPengajuan)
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
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'Kegiatan belum disetujui sehingga belum dapat mengunggah LPJ.');
        }

        $lpj = $db->table('lpj')
            ->where('id_pengajuan', $idPengajuan)
            ->orderBy('versi_revisi', 'DESC')
            ->orderBy('id_lpj', 'DESC')
            ->get()
            ->getRowArray();

        if (!$this->isReadyForLpj($pengajuan)) {
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'LPJ belum dapat diunggah sebelum kegiatan memasuki tahap pelaksanaan atau memiliki dokumen resmi/pencairan dana.');
        }

        if ($lpj && $lpj['status_verifikasi'] === 'Disetujui') {
            return redirect()->to(base_url('pengaju/lpj/selesai/' . $idPengajuan));
        }
        if ($lpj && $lpj['status_verifikasi'] === 'Belum Diperiksa') {
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'LPJ masih menunggu pemeriksaan dan belum dapat diunggah ulang.');
        }

        $pendukung = [];
        if ($lpj) {
            $pendukung = $db->table('dokumen_pendukung')
                ->where('id_pengajuan', $idPengajuan)
                ->where('id_lpj', $lpj['id_lpj'])
                ->get()
                ->getResultArray();
        }

        $catatanRevisi = null;
        if ($lpj && $lpj['status_verifikasi'] === 'Perlu Revisi') {
            $catatanRevisi = $db->table('keputusan k')
                ->select('k.*, p.nama AS nama_pemeriksa, r.nama_role AS role_pemeriksa')
                ->join('pengguna p', 'p.id_pengguna = k.id_pemeriksa', 'left')
                ->join('role r', 'r.id_role = p.id_role', 'left')
                ->where('k.id_pengajuan', $idPengajuan)
                ->where('k.objek_pemeriksaan', 'LPJ')
                ->where('k.keputusan', 'Revisi')
                ->orderBy('k.waktu_keputusan', 'DESC')
                ->get()
                ->getRowArray();
        }

        return view('pengaju/lpj/unggah', [
            'pengaju'       => $pengaju,
            'pengajuan'     => $pengajuan,
            'lpj'           => $lpj,
            'pendukung'     => $pendukung,
            'catatanRevisi' => $catatanRevisi,
            'verifikator'   => $this->getLpjExaminer($pengaju),
        ]);
    }

    /**
     * Simpan unggahan LPJ / Revisi LPJ (Layar 34 -> 36).
     */
    public function simpan(int $idPengajuan)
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
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'Kegiatan tidak valid untuk unggah LPJ.');
        }

        if (!$this->isReadyForLpj($pengajuan)) {
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'LPJ belum dapat diunggah sebelum kegiatan memasuki tahap pelaksanaan atau memiliki dokumen resmi/pencairan dana.');
        }

        $latestLpj = \Config\Database::connect()->table('lpj')
            ->where('id_pengajuan', $idPengajuan)
            ->orderBy('versi_revisi', 'DESC')
            ->orderBy('id_lpj', 'DESC')
            ->get()
            ->getRowArray();
        if ($latestLpj && !in_array($latestLpj['status_verifikasi'], ['Perlu Revisi', 'Ditolak'], true)) {
            if ($latestLpj['status_verifikasi'] === 'Disetujui') {
                return redirect()->to(base_url('pengaju/lpj/selesai/' . $idPengajuan));
            }
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'LPJ terbaru masih menunggu pemeriksaan dan belum dapat diunggah ulang.');
        }

        $fileLpj = $this->request->getFile('file_lpj');
        $resLpj  = $this->storeUploadedPdf($fileLpj, 'lpj');
        if (!$resLpj['ok']) {
            return redirect()->back()->with('errors', [$resLpj['error']]);
        }

        $lpjModel      = new LpjModel();
        $dokModel      = new DokumenPendukungModel();
        $latestLpj     = $lpjModel->where('id_pengajuan', $idPengajuan)->orderBy('versi_revisi', 'DESC')->first();
        $nextVersi     = $latestLpj ? ((int) $latestLpj['versi_revisi'] + 1) : 1;
        $isRevisi      = $latestLpj && $latestLpj['status_verifikasi'] === 'Perlu Revisi';
        $uploadErrors  = [];
        $pendukungData = [];

        $filesPendukung = $this->request->getFileMultiple('dokumen_pendukung');
        if (is_array($filesPendukung)) {
            foreach ($filesPendukung as $f) {
                if (!$f || $f->getError() === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $r = $this->storeUploadedPdf($f, 'lpj_pendukung');
                if (!$r['ok']) {
                    $uploadErrors[] = $r['error'];
                } else {
                    $pendukungData[] = $r;
                }
            }
        }

        if (!empty($uploadErrors)) {
            return redirect()->back()->with('errors', $uploadErrors);
        }

        $verifikator = $this->getLpjExaminer($pengaju);

        $db->transStart();
        $lpjModel->insert([
            'id_pengajuan'      => $idPengajuan,
            'file_lpj'          => $resLpj['path'],
            'versi_revisi'      => $nextVersi,
            'tanggal_unggah'    => date('Y-m-d H:i:s'),
            'status_verifikasi' => 'Belum Diperiksa',
        ]);
        $idLpj = (int) $lpjModel->getInsertID();

        foreach ($pendukungData as $pd) {
            $dokModel->insert([
                'id_pengajuan'   => $idPengajuan,
                'id_lpj'         => $idLpj,
                'nama_file'      => mb_substr($pd['original_name'], 0, 200),
                'path_file'      => $pd['path'],
                'ukuran_kb'      => $pd['size_kb'],
                'tanggal_unggah' => date('Y-m-d H:i:s'),
            ]);
        }

        $db->table('pengajuan_kegiatan')
            ->where('id_pengajuan', $idPengajuan)
            ->update(['tahap_saat_ini' => 'LPJ']);

        $aksiText = $isRevisi
            ? ($pengaju['nama_organisasi'] ?? 'Pengaju') . ' — Mengunggah ulang LPJ revisi (v' . $nextVersi . ')'
            : ($pengaju['nama_organisasi'] ?? 'Pengaju') . ' — Mengunggah LPJ ke ' . $verifikator['label'];

        $this->recordRiwayat(
            (int) $pengaju['id_pengguna'],
            'LPJ',
            'Menunggu Verifikasi',
            $aksiText,
            $idPengajuan,
            null
        );

        $this->notifyRole(
            $verifikator['role_id'],
            'LPJ kegiatan "' . $pengajuan['nama_kegiatan'] . '" telah diunggah dan menunggu verifikasi ' . $verifikator['label'] . '.',
            $idPengajuan,
            null
        );
        $db->transComplete();

        return view('pengaju/lpj/konfirmasi', [
            'pengaju'     => $pengaju,
            'pengajuan'   => $pengajuan,
            'idLpj'       => $idLpj,
            'verifikator' => $verifikator,
            'isRevisi'    => $isRevisi,
        ]);
    }

    /**
     * Halaman Kegiatan Selesai (Layar 38 — UC-13 A3).
     */
    public function selesai(int $idPengajuan)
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

        $latestLpj = $db->table('lpj')
            ->where('id_pengajuan', $idPengajuan)
            ->orderBy('versi_revisi', 'DESC')
            ->orderBy('id_lpj', 'DESC')
            ->get()
            ->getRowArray();

        if (!$pengajuan || !$latestLpj || $latestLpj['status_verifikasi'] !== 'Disetujui') {
            return redirect()->to(base_url('pengaju/lpj'));
        }

        $riwayat = $db->table('riwayat_status rs')
            ->select('rs.*, p.nama AS nama_pelaku, r.nama_role AS role_pelaku')
            ->join('pengguna p', 'p.id_pengguna = rs.id_pelaku', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('rs.id_pengajuan', $idPengajuan)
            ->orderBy('rs.waktu', 'DESC')
            ->get()
            ->getResultArray();

        return view('pengaju/lpj/selesai', [
            'pengaju'   => $pengaju,
            'pengajuan' => $pengajuan,
            'riwayat'   => $riwayat,
        ]);
    }

    private function isReadyForLpj(array $pengajuan): bool
    {
        if (in_array($pengajuan['tahap_saat_ini'], ['Pelaksanaan', 'LPJ', 'Selesai'], true)) {
            return true;
        }

        $idPengajuan = (int) $pengajuan['id_pengajuan'];
        $db = \Config\Database::connect();
        $hasOfficialDocument = $db->table('nodin_sk ns')
            ->join('peminjaman_ruangan pr', 'pr.id_peminjaman = ns.id_peminjaman', 'left')
            ->whereIn('ns.jenis_dokumen', ['Nota Dinas', 'SK'])
            ->groupStart()
                ->where('ns.id_pengajuan', $idPengajuan)
                ->orWhere('pr.id_pengajuan', $idPengajuan)
            ->groupEnd()
            ->countAllResults() > 0;
        $hasDisbursedFund = $db->table('pengajuan_dana')
            ->where('id_pengajuan', $idPengajuan)
            ->where('status_pencairan', 'Cair')
            ->countAllResults() > 0;
        $hasExistingLpj = $db->table('lpj')
            ->where('id_pengajuan', $idPengajuan)
            ->countAllResults() > 0;

        return $hasOfficialDocument || $hasDisbursedFund || $hasExistingLpj;
    }
}
