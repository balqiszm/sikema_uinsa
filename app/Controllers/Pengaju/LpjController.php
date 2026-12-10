<?php

namespace App\Controllers\Pengaju;

use App\Libraries\LpjPdfGenerator;
use App\Models\DokumenPendukungModel;
use App\Models\LpjModel;
use App\Models\LpjRealisasiModel;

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
        $statusFilter = in_array($statusFilter, ['belum', 'draft', 'diproses', 'revisi', 'selesai', 'ditolak'], true)
            ? $statusFilter
            : 'semua';
        $search      = trim((string) $this->request->getGet('q'));
        $db          = \Config\Database::connect();
        $verifikator = $this->getLpjExaminer($pengaju);

        $kegiatanBuilder = $db->table('pengajuan_kegiatan pk')
            ->select('pk.*, COALESCE(r.total_anggaran, 0) AS total_anggaran')
            ->join('rab r', 'r.id_pengajuan = pk.id_pengajuan', 'left')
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

        $items = [];
        foreach ($kegiatanRows as $k) {
            $pid = (int) $k['id_pengajuan'];
            $lpj = $lpjByPengajuan[$pid] ?? null;

            $readyForLpj = $lpj !== null
                || in_array($k['tahap_saat_ini'], ['Pelaksanaan', 'LPJ', 'Selesai'], true);

            if (!$readyForLpj) {
                continue;
            }

            if ($lpj === null) {
                $displayStatus = 'Menunggu LPJ';
                $filterKey     = 'belum';
            } elseif ($lpj['status_verifikasi'] === 'Draft') {
                $displayStatus = 'Draft';
                $filterKey     = 'draft';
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
            return $statusFilter === 'semua' || $it['filter_key'] === $statusFilter;
        }));

        $page = max(1, (int) $this->request->getGet('page_lpj'));
        $perPage = in_array((int) $this->request->getGet('per_page_lpj'), [10, 25, 50, 100], true) ? (int) $this->request->getGet('per_page_lpj') : 10;
        $pager = service('pager');
        $pager->makeLinks($page, $perPage, count($filtered), 'si_kema', 0, 'lpj');
        $filtered = array_slice($filtered, ($page - 1) * $perPage, $perPage);

        return view('pengaju/lpj/index', [
            'pengaju'      => $pengaju,
            'items'        => $filtered,
            'pager'        => $pager,
            'pagerGroup'   => 'lpj',
            'statusFilter' => $statusFilter,
            'search'       => $search,
        ]);
    }

    /**
     * Form Buat / Edit Draft / Revisi LPJ.
     */
    public function unggah(int $idPengajuan)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $context = $this->loadLpjContext($idPengajuan, (int) $pengaju['id_organisasi']);
        if (!$context) {
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'Kegiatan belum disetujui sehingga belum dapat mengisi LPJ.');
        }

        $pengajuan = $context['pengajuan'];
        $lpj       = $context['lpj'];

        if (!$this->isReadyForLpj($pengajuan)) {
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'LPJ hanya dapat diunggah setelah kegiatan memasuki tahap Pelaksanaan.');
        }

        if ($lpj && $lpj['status_verifikasi'] === 'Disetujui') {
            return redirect()->to(base_url('pengaju/lpj/detail/' . $idPengajuan));
        }
        if ($lpj && in_array($lpj['status_verifikasi'], ['Belum Diperiksa', 'Diproses'], true)) {
            return redirect()->to(base_url('pengaju/lpj/detail/' . $idPengajuan))
                ->with('error', 'LPJ sedang dalam proses pemeriksaan dan tidak dapat diedit.');
        }

        $realisasiItems = $context['realisasi'];
        if (empty($realisasiItems) && !empty($context['rabItems'])) {
            foreach ($context['rabItems'] as $ri) {
                $realisasiItems[] = [
                    'id_rab_item'        => (int) $ri['id_rab_item'],
                    'uraian_pengeluaran' => $ri['uraian_item'],
                    'anggaran_rab'       => (float) $ri['subtotal'],
                    'realisasi_biaya'    => (float) $ri['subtotal'],
                    'keterangan'         => '',
                ];
            }
        }

        return view('pengaju/lpj/unggah', [
            'pengaju'        => $pengaju,
            'pengajuan'      => $pengajuan,
            'lpj'            => $lpj,
            'rab'            => $context['rab'],
            'dana'           => $context['dana'],
            'sk'             => $context['sk'],
            'nodin'          => $context['nodin'],
            'realisasiItems' => $realisasiItems,
            'pendukung'      => $context['documents'],
            'catatanRevisi'  => $context['catatanRevisi'],
            'verifikator'    => $this->getLpjExaminer($pengaju),
        ]);
    }

    /**
     * Simpan Draft LPJ atau Kirim LPJ ke Verifikator.
     */
    public function simpan(int $idPengajuan)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $context = $this->loadLpjContext($idPengajuan, (int) $pengaju['id_organisasi']);
        if (!$context) {
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'Kegiatan tidak valid untuk pelaporan LPJ.');
        }

        $pengajuan = $context['pengajuan'];
        $latestLpj = $context['lpj'];

        if (!$this->isReadyForLpj($pengajuan)) {
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'LPJ hanya dapat diunggah setelah kegiatan memasuki tahap Pelaksanaan.');
        }

        if ($latestLpj && !in_array($latestLpj['status_verifikasi'], ['Draft', 'Perlu Revisi', 'Ditolak'], true)) {
            if ($latestLpj['status_verifikasi'] === 'Disetujui') {
                return redirect()->to(base_url('pengaju/lpj/detail/' . $idPengajuan));
            }
            return redirect()->to(base_url('pengaju/lpj/detail/' . $idPengajuan))
                ->with('error', 'LPJ terbaru masih menunggu pemeriksaan dan belum dapat diubah.');
        }

        $action   = $this->request->getPost('action') === 'draft' ? 'draft' : 'submit';
        $isDraft  = $action === 'draft';

        $tanggalPelaksanaan  = trim((string) $this->request->getPost('tanggal_pelaksanaan'));
        $lokasiPelaksanaan   = trim((string) $this->request->getPost('lokasi_pelaksanaan'));
        $jumlahPesertaHadir  = (int) $this->request->getPost('jumlah_peserta_hadir');
        $ketuaPelaksana      = trim((string) $this->request->getPost('ketua_pelaksana'));
        $bendahara           = trim((string) $this->request->getPost('bendahara'));
        $ringkasan           = trim((string) $this->request->getPost('ringkasan_pelaksanaan'));
        $kendalaEvaluasi     = trim((string) $this->request->getPost('kendala_evaluasi'));
        $realisasiSusunan    = trim((string) $this->request->getPost('realisasi_susunan_acara'));
        $catatanPenutup      = trim((string) $this->request->getPost('catatan_penutup'));

        $realisasiParsed = $this->parseRealisasiFromPost();
        $errors          = $realisasiParsed['errors'];

        if ($tanggalPelaksanaan !== '') {
            $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $tanggalPelaksanaan);
            if (!$parsedDate || $parsedDate->format('Y-m-d') !== $tanggalPelaksanaan) {
                $errors[] = 'Format tanggal pelaksanaan tidak valid.';
            }
        }

        if (!$isDraft) {
            if ($tanggalPelaksanaan === '') {
                $errors[] = 'Tanggal pelaksanaan wajib diisi sebelum mengirim LPJ.';
            }
            if (mb_strlen($lokasiPelaksanaan) < 3) {
                $errors[] = 'Lokasi pelaksanaan wajib diisi (minimal 3 karakter).';
            }
            if ($jumlahPesertaHadir <= 0) {
                $errors[] = 'Jumlah peserta hadir harus lebih dari 0.';
            }
            if (mb_strlen($ketuaPelaksana) < 2) {
                $errors[] = 'Nama ketua pelaksana wajib diisi.';
            }
            if (mb_strlen($ringkasan) < 10) {
                $errors[] = 'Ringkasan pelaksanaan dan capaian kegiatan wajib diisi (minimal 10 karakter).';
            }
        }

        // Validasi opsional file_lpj (PDF)
        $fileLpj     = $this->request->getFile('file_lpj');
        $newLpjPath  = null;
        if ($fileLpj && $fileLpj->getError() !== UPLOAD_ERR_NO_FILE) {
            $resLpj = $this->storeUploadedPdf($fileLpj, 'lpj');
            if (!$resLpj['ok']) {
                $errors[] = $resLpj['error'];
            } else {
                $newLpjPath = $resLpj['path'];
            }
        }

        // Validasi lampiran pendukung (PDF / JPG / PNG)
        $pendukungData  = [];
        $filesPendukung = $this->request->getFileMultiple('dokumen_pendukung');
        if (is_array($filesPendukung)) {
            foreach ($filesPendukung as $f) {
                if (!$f || $f->getError() === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $r = $this->storeUploadedLpjAttachment($f, 'lpj_pendukung');
                if (!$r['ok']) {
                    $errors[] = $r['error'];
                } else {
                    $pendukungData[] = $r;
                }
            }
        }

        $hasExistingLpjFile = !empty($latestLpj['file_lpj']) && is_file(WRITEPATH . ltrim((string) $latestLpj['file_lpj'], '/\\'));
        if (!$isDraft && $newLpjPath === null && !$hasExistingLpjFile) {
            $errors[] = 'Berkas dokumen LPJ (PDF) wajib diunggah sebelum mengirim LPJ.';
        }

        if (!empty($errors)) {
            if ($newLpjPath !== null) {
                $tmpLpj = WRITEPATH . ltrim($newLpjPath, '/\\');
                if (is_file($tmpLpj)) {
                    @unlink($tmpLpj);
                }
            }
            foreach ($pendukungData as $pd) {
                $tmpPd = WRITEPATH . ltrim((string) ($pd['path'] ?? ''), '/\\');
                if ($tmpPd !== '' && is_file($tmpPd)) {
                    @unlink($tmpPd);
                }
            }
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $db                = \Config\Database::connect();
        $lpjModel          = new LpjModel();
        $realisasiModel    = new LpjRealisasiModel();
        $dokModel          = new DokumenPendukungModel();
        $verifikator       = $this->getLpjExaminer($pengaju);
        $now               = date('Y-m-d H:i:s');
        $targetStatus      = $isDraft ? 'Draft' : 'Belum Diperiksa';
        $isUpdateDraft     = $latestLpj && $latestLpj['status_verifikasi'] === 'Draft';
        $isRevisi          = $latestLpj && in_array($latestLpj['status_verifikasi'], ['Perlu Revisi', 'Ditolak'], true);
        $finalFilePath     = $newLpjPath ?? ($latestLpj['file_lpj'] ?? null);

        $payload = [
            'id_pengajuan'            => $idPengajuan,
            'file_lpj'                => $finalFilePath,
            'tanggal_pelaksanaan'     => $tanggalPelaksanaan !== '' ? $tanggalPelaksanaan : null,
            'lokasi_pelaksanaan'      => $lokasiPelaksanaan !== '' ? $lokasiPelaksanaan : null,
            'jumlah_peserta_hadir'    => $jumlahPesertaHadir > 0 ? $jumlahPesertaHadir : null,
            'ketua_pelaksana'         => $ketuaPelaksana !== '' ? $ketuaPelaksana : null,
            'bendahara'               => $bendahara !== '' ? $bendahara : null,
            'ringkasan_pelaksanaan'   => $ringkasan !== '' ? $ringkasan : null,
            'kendala_evaluasi'        => $kendalaEvaluasi !== '' ? $kendalaEvaluasi : null,
            'realisasi_susunan_acara' => $realisasiSusunan !== '' ? $realisasiSusunan : null,
            'total_realisasi'         => $realisasiParsed['total'],
            'catatan_penutup'         => $catatanPenutup !== '' ? $catatanPenutup : null,
            'status_verifikasi'       => $targetStatus,
            'updated_at'              => $now,
        ];

        $db->transStart();

        if ($isUpdateDraft) {
            $idLpj = (int) $latestLpj['id_lpj'];
            if (!$isDraft) {
                $payload['tanggal_unggah'] = $now;
            }
            $lpjModel->update($idLpj, $payload);
        } else {
            $nextVersi = $latestLpj ? ((int) $latestLpj['versi_revisi'] + 1) : 1;
            $payload['versi_revisi']   = $nextVersi;
            $payload['tanggal_unggah'] = $now;
            $lpjModel->insert($payload);
            $idLpj = (int) $lpjModel->getInsertID();

            // Bawa lampiran dari versi sebelumnya jika membuat revisi/draft baru
            if ($latestLpj) {
                $prevDocs = $dokModel->where('id_lpj', (int) $latestLpj['id_lpj'])->findAll();
                foreach ($prevDocs as $pd) {
                    $dokModel->insert([
                        'id_pengajuan'   => $idPengajuan,
                        'id_lpj'         => $idLpj,
                        'nama_file'      => $pd['nama_file'],
                        'path_file'      => $pd['path_file'],
                        'ukuran_kb'      => $pd['ukuran_kb'],
                        'tanggal_unggah' => $pd['tanggal_unggah'],
                    ]);
                }
            }
        }

        // Simpan ulang rincian realisasi anggaran untuk id_lpj ini
        $realisasiModel->where('id_lpj', $idLpj)->delete();
        foreach ($realisasiParsed['items'] as $item) {
            $realisasiModel->insert([
                'id_lpj'             => $idLpj,
                'id_rab_item'        => $item['id_rab_item'],
                'uraian_pengeluaran' => $item['uraian_pengeluaran'],
                'anggaran_rab'       => $item['anggaran_rab'],
                'realisasi_biaya'    => $item['realisasi_biaya'],
                'keterangan'         => $item['keterangan'],
            ]);
        }

        foreach ($pendukungData as $pd) {
            $dokModel->insert([
                'id_pengajuan'   => $idPengajuan,
                'id_lpj'         => $idLpj,
                'nama_file'      => mb_substr($pd['original_name'], 0, 200),
                'path_file'      => $pd['path'],
                'ukuran_kb'      => $pd['size_kb'],
                'tanggal_unggah' => $now,
            ]);
        }

        if (!$isDraft) {
            $db->table('pengajuan_kegiatan')
                ->where('id_pengajuan', $idPengajuan)
                ->update(['tahap_saat_ini' => 'LPJ']);

            $versiLabel = $isUpdateDraft ? (int) $latestLpj['versi_revisi'] : (int) ($payload['versi_revisi'] ?? 1);
            $aksiText   = ($isRevisi || $versiLabel > 1)
                ? ($pengaju['nama_organisasi'] ?? 'Pengaju') . ' — Mengirim ulang LPJ revisi (v' . $versiLabel . ')'
                : ($pengaju['nama_organisasi'] ?? 'Pengaju') . ' — Mengirim LPJ ke ' . $verifikator['label'];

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
                'LPJ kegiatan "' . $pengajuan['nama_kegiatan'] . '" telah dikirim dan menunggu verifikasi ' . $verifikator['label'] . '.',
                $idPengajuan,
                null,
                $verifikator['id_organisasi'] ?? null
            );
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('errors', ['Gagal menyimpan data LPJ. Silakan coba lagi.']);
        }

        if ($isDraft) {
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('success', 'Draft LPJ berhasil disimpan.');
        }

        return view('pengaju/lpj/konfirmasi', [
            'pengaju'     => $pengaju,
            'pengajuan'   => $pengajuan,
            'idLpj'       => $idLpj,
            'verifikator' => $verifikator,
            'isRevisi'    => $isRevisi,
        ]);
    }

    /**
     * Detail LPJ, Realisasi Anggaran, Status, dan Riwayat Pemeriksaan untuk Pengaju.
     */
    public function detail(int $idPengajuan)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $context = $this->loadLpjContext($idPengajuan, (int) $pengaju['id_organisasi']);
        if (!$context || !$context['lpj']) {
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'Data LPJ belum tersedia untuk kegiatan tersebut.');
        }

        return view('pengaju/lpj/detail', [
            'pengaju'        => $pengaju,
            'pengajuan'      => $context['pengajuan'],
            'lpj'            => $context['lpj'],
            'rab'            => $context['rab'],
            'dana'           => $context['dana'],
            'sk'             => $context['sk'],
            'nodin'          => $context['nodin'],
            'realisasiItems' => $context['realisasi'],
            'pendukung'      => $context['documents'],
            'decisions'      => $context['decisions'],
            'riwayat'        => $context['riwayat'],
            'verifikator'    => $this->getLpjExaminer($pengaju),
        ]);
    }

    /**
     * Preview Dokumen LPJ yang diunggah Pengaju.
     */
    public function preview(int $idPengajuan)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $from    = $this->request->getGet('from') === 'index' ? 'index' : 'detail';
        $backUrl = $from === 'index'
            ? base_url('pengaju/lpj')
            : base_url('pengaju/lpj/detail/' . $idPengajuan);

        $db           = \Config\Database::connect();
        $rawPengajuan = $db->table('pengajuan_kegiatan')
            ->where('id_pengajuan', $idPengajuan)
            ->get()
            ->getRowArray();

        if (!$rawPengajuan) {
            return $this->response->setStatusCode(404)->setBody(view('pengaju/lpj/preview_uploaded', [
                'pengaju'     => $pengaju,
                'pengajuan'   => ['id_pengajuan' => $idPengajuan, 'kode_pengajuan' => '-', 'nama_kegiatan' => 'Tidak Ditemukan'],
                'lpj'         => null,
                'hasFile'     => false,
                'errorType'   => 'metadata_missing',
                'fileMissing' => false,
                'fileName'    => null,
                'fileSizeKb'  => null,
                'previewUrl'  => null,
                'backUrl'     => base_url('pengaju/lpj'),
            ]));
        }

        if ((int) $rawPengajuan['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return $this->response->setStatusCode(403)->setBody(view('pengaju/lpj/preview_uploaded', [
                'pengaju'     => $pengaju,
                'pengajuan'   => ['id_pengajuan' => $idPengajuan, 'kode_pengajuan' => '-', 'nama_kegiatan' => 'Akses Ditolak'],
                'lpj'         => null,
                'hasFile'     => false,
                'errorType'   => 'forbidden',
                'fileMissing' => false,
                'fileName'    => null,
                'fileSizeKb'  => null,
                'previewUrl'  => null,
                'backUrl'     => base_url('pengaju/lpj'),
            ]));
        }

        $context = $this->loadLpjContext($idPengajuan, (int) $pengaju['id_organisasi']);
        if (!$context || !$context['lpj']) {
            return $this->response->setStatusCode(404)->setBody(view('pengaju/lpj/preview_uploaded', [
                'pengaju'     => $pengaju,
                'pengajuan'   => $rawPengajuan,
                'lpj'         => null,
                'hasFile'     => false,
                'errorType'   => 'metadata_missing',
                'fileMissing' => false,
                'fileName'    => null,
                'fileSizeKb'  => null,
                'previewUrl'  => null,
                'backUrl'     => base_url('pengaju/lpj'),
            ]));
        }

        $lpj        = $context['lpj'];
        $hasFile    = false;
        $errorType  = null;
        $previewUrl = null;
        $fileName   = null;
        $fileSizeKb = null;

        if (empty($lpj['file_lpj'])) {
            $errorType = 'not_uploaded';
        } else {
            $uploadRoot = realpath(WRITEPATH . 'uploads');
            $fullPath   = realpath(WRITEPATH . ltrim((string) $lpj['file_lpj'], '/\\'));
            $prefix     = $uploadRoot ? $uploadRoot . DIRECTORY_SEPARATOR : '';
            if (!$uploadRoot || !$fullPath || !is_file($fullPath) || strncasecmp($fullPath, $prefix, strlen($prefix)) !== 0) {
                $errorType = 'file_missing';
            } else {
                $size = (int) filesize($fullPath);
                $fh   = @fopen($fullPath, 'rb');
                $head = $fh ? fread($fh, 5) : '';
                if ($fh) {
                    fclose($fh);
                }
                if ($size <= 0 || $head !== '%PDF-') {
                    $errorType = 'corrupt_pdf';
                } else {
                    $hasFile    = true;
                    $fileName   = basename($fullPath);
                    $fileSizeKb = round($size / 1024, 1);
                    $previewUrl = base_url('pengaju/berkas/lpj/' . (int) $lpj['id_lpj']) . '?mode=preview';
                }
            }
        }

        return view('pengaju/lpj/preview_uploaded', [
            'pengaju'     => $pengaju,
            'pengajuan'   => $context['pengajuan'],
            'lpj'         => $lpj,
            'hasFile'     => $hasFile,
            'errorType'   => $errorType,
            'fileMissing' => $errorType === 'file_missing',
            'fileName'    => $fileName,
            'fileSizeKb'  => $fileSizeKb,
            'previewUrl'  => $previewUrl,
            'backUrl'     => $backUrl,
        ]);
    }

    /**
     * Unduh Dokumen LPJ berbentuk PDF yang digenerate dari data database.
     */
    public function unduh(int $idPengajuan)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $context = $this->loadLpjContext($idPengajuan, (int) $pengaju['id_organisasi']);
        if (!$context || !$context['lpj']) {
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'Dokumen LPJ tidak ditemukan.');
        }

        $verifikator = $this->getLpjExaminer($pengaju);
        $pdf         = LpjPdfGenerator::buildPdf([
            'pengajuan'   => $context['pengajuan'],
            'lpj'         => $context['lpj'],
            'rab'         => $context['rab'],
            'dana'        => $context['dana'],
            'sk'          => $context['sk'],
            'nodin'       => $context['nodin'],
            'realisasi'   => $context['realisasi'],
            'documents'   => $context['documents'],
            'verifikator' => $verifikator['label'],
        ]);

        $filename = 'LPJ_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $context['pengajuan']['kode_pengajuan']) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($pdf);
    }

    /**
     * Hapus lampiran pendukung saat LPJ masih Draft atau Perlu Revisi.
     */
    public function hapusLampiran(int $idDokumen)
    {
        $pengaju = $this->getCurrentPengaju();
        if (!$pengaju || empty($pengaju['id_organisasi'])) {
            return redirect()->to(base_url('dashboard'));
        }

        $db  = \Config\Database::connect();
        $doc = $db->table('dokumen_pendukung dp')
            ->select('dp.*, l.status_verifikasi, pk.id_organisasi')
            ->join('lpj l', 'l.id_lpj = dp.id_lpj', 'inner')
            ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = l.id_pengajuan', 'inner')
            ->where('dp.id_dokumen', $idDokumen)
            ->get()
            ->getRowArray();

        if (!$doc || (int) $doc['id_organisasi'] !== (int) $pengaju['id_organisasi']) {
            return redirect()->to(base_url('pengaju/lpj'))
                ->with('error', 'Lampiran tidak ditemukan.');
        }

        if (!in_array($doc['status_verifikasi'], ['Draft', 'Perlu Revisi', 'Ditolak'], true)) {
            return redirect()->to(base_url('pengaju/lpj/detail/' . (int) $doc['id_pengajuan']))
                ->with('error', 'Lampiran tidak dapat dihapus karena LPJ sedang diperiksa atau sudah disetujui.');
        }

        $db->table('dokumen_pendukung')->where('id_dokumen', $idDokumen)->delete();

        $otherRef = $db->table('dokumen_pendukung')->where('path_file', $doc['path_file'])->countAllResults();
        if ($otherRef === 0) {
            $abs = WRITEPATH . ltrim((string) $doc['path_file'], '/');
            if (is_file($abs)) {
                @unlink($abs);
            }
        }

        return redirect()->to(base_url('pengaju/lpj/unggah/' . (int) $doc['id_pengajuan']))
            ->with('success', 'Lampiran berhasil dihapus.');
    }

    /**
     * Halaman Kegiatan Selesai (Layar 38 — UC-13 A3).
     */
    public function selesai(int $idPengajuan)
    {
        return redirect()->to(base_url('pengaju/lpj/detail/' . $idPengajuan));
    }

    /**
     * @return ?array<string, mixed>
     */
    private function loadLpjContext(int $idPengajuan, int $idOrganisasi): ?array
    {
        $db        = \Config\Database::connect();
        $pengajuan = $db->table('pengajuan_kegiatan pk')
            ->select('pk.*, o.nama_organisasi, o.jenis_organisasi, o.prodi_fakultas_induk, u.nama AS nama_pengaju')
            ->join('organisasi o', 'o.id_organisasi = pk.id_organisasi', 'inner')
            ->join('pengguna u', 'u.id_pengguna = pk.id_pengaju', 'inner')
            ->where('pk.id_pengajuan', $idPengajuan)
            ->where('pk.id_organisasi', $idOrganisasi)
            ->whereIn('pk.status_pengajuan', ['Disetujui', 'Selesai'])
            ->get()
            ->getRowArray();

        if (!$pengajuan) {
            return null;
        }

        $lpj = $db->table('lpj')
            ->where('id_pengajuan', $idPengajuan)
            ->orderBy('versi_revisi', 'DESC')
            ->orderBy('id_lpj', 'DESC')
            ->get()
            ->getRowArray();

        $rab      = $db->table('rab')->where('id_pengajuan', $idPengajuan)->get()->getRowArray();
        $rabItems = $rab
            ? $db->table('rab_item')->where('id_rab', (int) $rab['id_rab'])->orderBy('id_rab_item', 'ASC')->get()->getResultArray()
            : [];
        $dana     = $db->table('pengajuan_dana')
            ->where('id_pengajuan', $idPengajuan)
            ->orderBy('id_dana', 'DESC')
            ->get()
            ->getRowArray();
        $sk       = $db->table('nodin_sk')
            ->where('id_pengajuan', $idPengajuan)
            ->where('jenis_dokumen', 'SK')
            ->orderBy('tanggal_terbit', 'DESC')
            ->get()
            ->getRowArray();
        $nodin    = $db->table('nodin_sk ns')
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

        $realisasi = $lpj
            ? $db->table('lpj_realisasi')->where('id_lpj', (int) $lpj['id_lpj'])->orderBy('id_realisasi', 'ASC')->get()->getResultArray()
            : [];
        $documents = $lpj
            ? $db->table('dokumen_pendukung')->where('id_lpj', (int) $lpj['id_lpj'])->orderBy('id_dokumen', 'ASC')->get()->getResultArray()
            : [];
        $decisions = $db->table('keputusan k')
            ->select('k.*, p.nama AS nama_pemeriksa, r.nama_role AS role_pemeriksa')
            ->join('pengguna p', 'p.id_pengguna = k.id_pemeriksa', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('k.id_pengajuan', $idPengajuan)
            ->where('k.objek_pemeriksaan', 'LPJ')
            ->orderBy('k.waktu_keputusan', 'DESC')
            ->get()
            ->getResultArray();
        $catatanRevisi = null;
        if ($lpj && $lpj['status_verifikasi'] === 'Perlu Revisi') {
            foreach ($decisions as $d) {
                if ($d['keputusan'] === 'Revisi') {
                    $catatanRevisi = $d;
                    break;
                }
            }
        }
        $riwayat = $db->table('riwayat_status rs')
            ->select('rs.*, p.nama AS nama_pelaku, r.nama_role AS role_pelaku')
            ->join('pengguna p', 'p.id_pengguna = rs.id_pelaku', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('rs.id_pengajuan', $idPengajuan)
            ->orderBy('rs.waktu', 'DESC')
            ->orderBy('rs.id_riwayat', 'DESC')
            ->get()
            ->getResultArray();

        return [
            'pengajuan'     => $pengajuan,
            'lpj'           => $lpj ?: null,
            'rab'           => $rab ?: null,
            'rabItems'      => $rabItems,
            'dana'          => $dana ?: null,
            'sk'            => $sk ?: null,
            'nodin'         => $nodin ?: null,
            'realisasi'     => $realisasi,
            'documents'     => $documents,
            'decisions'     => $decisions,
            'catatanRevisi' => $catatanRevisi,
            'riwayat'       => $riwayat,
        ];
    }

    /**
     * @return array{items: list<array<string, mixed>>, total: float, errors: list<string>}
     */
    private function parseRealisasiFromPost(): array
    {
        $uraians     = (array) $this->request->getPost('realisasi_uraian');
        $rabIds      = (array) $this->request->getPost('realisasi_rab_id');
        $anggarans   = (array) $this->request->getPost('realisasi_anggaran');
        $biayas      = (array) $this->request->getPost('realisasi_biaya');
        $keterangans = (array) $this->request->getPost('realisasi_keterangan');

        $items  = [];
        $total  = 0.0;
        $errors = [];

        foreach ($uraians as $idx => $rawUraian) {
            $uraian = trim((string) $rawUraian);
            $rawRab = trim((string) ($anggarans[$idx] ?? '0'));
            $rawReal = trim((string) ($biayas[$idx] ?? '0'));
            $ket    = trim((string) ($keterangans[$idx] ?? ''));
            $rabId  = isset($rabIds[$idx]) && (int) $rabIds[$idx] > 0 ? (int) $rabIds[$idx] : null;

            if ($uraian === '' && ($rawReal === '' || $rawReal === '0')) {
                continue;
            }
            if ($uraian === '') {
                $errors[] = 'Uraian pengeluaran realisasi baris ke-' . ($idx + 1) . ' tidak boleh kosong.';
                continue;
            }
            if (!is_numeric($rawRab) || (float) $rawRab < 0 || !is_numeric($rawReal) || (float) $rawReal < 0) {
                $errors[] = 'Nominal anggaran dan realisasi pada "' . $uraian . '" harus berupa angka >= 0.';
                continue;
            }

            $anggaranVal = round((float) $rawRab, 2);
            $realVal     = round((float) $rawReal, 2);
            $total      += $realVal;

            $items[] = [
                'id_rab_item'        => $rabId,
                'uraian_pengeluaran' => mb_substr($uraian, 0, 200),
                'anggaran_rab'       => $anggaranVal,
                'realisasi_biaya'    => $realVal,
                'keterangan'         => $ket !== '' ? mb_substr($ket, 0, 255) : null,
            ];
        }

        return [
            'items'  => $items,
            'total'  => round($total, 2),
            'errors' => $errors,
        ];
    }

    private function isReadyForLpj(array $pengajuan): bool
    {
        if (
            in_array($pengajuan['status_pengajuan'] ?? '', ['Disetujui', 'Selesai'], true)
            && in_array($pengajuan['tahap_saat_ini'] ?? '', ['Pelaksanaan', 'LPJ', 'Selesai'], true)
        ) {
            return true;
        }

        $idPengajuan = (int) $pengajuan['id_pengajuan'];
        $hasExistingLpj = \Config\Database::connect()->table('lpj')
            ->where('id_pengajuan', $idPengajuan)
            ->countAllResults() > 0;

        return $hasExistingLpj;
    }
}
