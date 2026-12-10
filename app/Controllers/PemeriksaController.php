<?php

namespace App\Controllers;

use App\Libraries\PemeriksaWorkflow;

class PemeriksaController extends BaseController
{
    public function dashboard()
    {
        $tasks      = $this->getPendingTasks();
        $decisions  = $this->getDecisionSummary();
        $roleId     = (int) session()->get('id_role');
        $taskCounts = [
            'proposal' => 0,
            'ruangan'  => 0,
            'dana'     => 0,
            'lpj'      => 0,
        ];
        foreach ($tasks as $task) {
            if (isset($taskCounts[$task['type']])) {
                $taskCounts[$task['type']]++;
            }
        }

        $stats       = [
            'menunggu' => count($tasks),
            'disetujui' => $decisions['Setuju'] ?? 0,
            'revisi'    => $decisions['Revisi'] ?? 0,
            'ditolak'   => $decisions['Tolak'] ?? 0,
        ];
        $focus = match ($roleId) {
            2 => 'Fokus Prodi: proposal HIMA dan LPJ yang menunggu verifikasi.',
            3 => 'Fokus Fakultas/Akademik: proposal, peminjaman ruangan, pendanaan, dan LPJ.',
            4 => 'Fokus Wakil Rektor: proposal, pendanaan organisasi universitas, penerbitan SK, serta LPJ.',
            default => 'Tugas pemeriksaan berdasarkan kewenangan Anda.',
        };

        return view('pemeriksa/dashboard', [
            'tasks'      => array_slice($tasks, 0, 6),
            'stats'      => $stats,
            'taskCounts' => $taskCounts,
            'focus'      => $focus,
            'roleId'     => $roleId,
        ]);
    }

    public function tugas()
    {
        $roleId = (int) session()->get('id_role');
        $allowedTypes = match ($roleId) {
            2 => ['proposal' => 'Proposal', 'lpj' => 'LPJ'],
            3 => [
                'proposal' => 'Proposal',
                'ruangan'  => 'Peminjaman Ruangan',
                'lpj'      => 'LPJ',
            ],
            4 => [
                'proposal' => 'Proposal',
                'lpj'      => 'LPJ',
            ],
            default => [],
        };

        $type = strtolower(trim((string) $this->request->getGet('jenis')));
        $type = array_key_exists($type, $allowedTypes) ? $type : '';
        $statusFilter = trim((string) $this->request->getGet('status'));
        $orgFilter    = trim((string) $this->request->getGet('org'));
        $term         = trim((string) $this->request->getGet('q'));
        $sort         = strtolower(trim((string) $this->request->getGet('sort')));
        $sort         = in_array($sort, ['nomor', 'waktu'], true) ? $sort : 'waktu';
        $dir          = strtolower(trim((string) $this->request->getGet('dir')));
        $dir          = in_array($dir, ['asc', 'desc'], true) ? $dir : 'desc';

        $allRoleTasks = $this->getPendingTasks('');
        $availableStatuses = [];
        $availableOrgs     = [];
        foreach ($allRoleTasks as $t) {
            if (!empty($t['status']) && !in_array($t['status'], $availableStatuses, true)) {
                $availableStatuses[] = $t['status'];
            }
            if (!empty($t['organization']) && $t['organization'] !== '-' && !in_array($t['organization'], $availableOrgs, true)) {
                $availableOrgs[] = $t['organization'];
            }
        }
        sort($availableStatuses);
        sort($availableOrgs);

        $tasks = $type === '' ? $allRoleTasks : array_values(array_filter(
            $allRoleTasks,
            static fn (array $task): bool => $task['type'] === $type
        ));

        if ($statusFilter !== '') {
            $tasks = array_values(array_filter(
                $tasks,
                static fn (array $task): bool => strcasecmp((string) $task['status'], $statusFilter) === 0
            ));
        }

        if ($orgFilter !== '' && $roleId !== 2) {
            $tasks = array_values(array_filter(
                $tasks,
                static fn (array $task): bool => strcasecmp((string) $task['organization'], $orgFilter) === 0
            ));
        }

        if ($term !== '') {
            $tasks = array_values(array_filter($tasks, static function (array $task) use ($term): bool {
                return stripos((string) $task['reference'], $term) !== false
                    || stripos((string) $task['name'], $term) !== false
                    || stripos((string) $task['organization'], $term) !== false
                    || stripos((string) $task['submitter'], $term) !== false;
            }));
        }

        usort($tasks, static function (array $a, array $b) use ($sort, $dir): int {
            $cmp = match ($sort) {
                'nomor' => strnatcasecmp((string) $a['reference'], (string) $b['reference']),
                default => strcmp((string) ($a['date'] ?? ''), (string) ($b['date'] ?? '')),
            };
            if ($cmp === 0) {
                $cmp = (int) $a['id'] <=> (int) $b['id'];
            }

            return $dir === 'asc' ? $cmp : -$cmp;
        });

        $page = max(1, (int) $this->request->getGet('page_tugas'));
        $perPage = in_array((int) $this->request->getGet('per_page_tugas'), [10, 25, 50, 100], true) ? (int) $this->request->getGet('per_page_tugas') : 10;
        $pager = service('pager');
        $pager->makeLinks($page, $perPage, count($tasks), 'si_kema', 0, 'tugas');
        $tasks = array_slice($tasks, ($page - 1) * $perPage, $perPage);

        $inboxContext = $this->inboxContextQuery($term, $type, $statusFilter, $orgFilter, $sort, $dir);
        foreach ($tasks as &$task) {
            $task['url'] .= $inboxContext;
        }
        unset($task);

        return view('pemeriksa/tugas', [
            'tasks'             => $tasks,
            'type'              => $type,
            'statusFilter'      => $statusFilter,
            'orgFilter'         => $orgFilter,
            'term'              => $term,
            'sort'              => $sort,
            'dir'               => $dir,
            'allowedTypes'      => $allowedTypes,
            'availableStatuses' => $availableStatuses,
            'availableOrgs'     => $availableOrgs,
            'roleId'            => $roleId,
            'pager'             => $pager,
            'pagerGroup'        => 'tugas',
        ]);
    }

    public function riwayat()
    {
        $roleId  = (int) session()->get('id_role');
        $actorId = (int) session()->get('id_pengguna');

        $allowedObjects = match ($roleId) {
            2 => ['Proposal', 'LPJ'],
            3 => ['Proposal', 'Peminjaman Ruangan', 'LPJ'],
            4 => ['Proposal', 'LPJ'],
            default => [],
        };

        $objekFilter     = trim((string) $this->request->getGet('objek'));
        $objekFilter     = in_array($objekFilter, $allowedObjects, true) ? $objekFilter : '';
        $keputusanFilter = trim((string) $this->request->getGet('keputusan'));
        $keputusanFilter = in_array($keputusanFilter, ['Setuju', 'Revisi', 'Tolak'], true) ? $keputusanFilter : '';
        $orgFilter       = $roleId === 2 ? '' : trim((string) $this->request->getGet('org'));
        $term            = trim((string) $this->request->getGet('q'));
        $sort            = strtolower(trim((string) $this->request->getGet('sort')));
        $sort            = in_array($sort, ['nomor', 'waktu'], true) ? $sort : 'waktu';
        $dir             = strtolower(trim((string) $this->request->getGet('dir')));
        $dir             = in_array($dir, ['asc', 'desc'], true) ? $dir : 'desc';

        $db = \Config\Database::connect();

        $orgBuilder = $db->table('keputusan k')
            ->select('COALESCE(op.nama_organisasi, om.nama_organisasi) AS nama_organisasi', false)
            ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = k.id_pengajuan', 'left')
            ->join('organisasi op', 'op.id_organisasi = pk.id_organisasi', 'left')
            ->join('peminjaman_ruangan pm', 'pm.id_peminjaman = k.id_peminjaman', 'left')
            ->join('pengguna pu', 'pu.id_pengguna = pm.id_pengaju', 'left')
            ->join('organisasi om', 'om.id_organisasi = pu.id_organisasi', 'left')
            ->where('k.id_pemeriksa', $actorId);
        if ($allowedObjects !== []) {
            $orgBuilder->whereIn('k.objek_pemeriksaan', $allowedObjects);
        }
        if ($roleId === 2) {
            $orgBuilder->where('op.jenis_organisasi', 'HIMA');
        }
        $orgRows = $orgBuilder->get()->getResultArray();
        $availableOrgs = [];
        foreach ($orgRows as $or) {
            $orgName = trim((string) ($or['nama_organisasi'] ?? ''));
            if ($orgName !== '' && !in_array($orgName, $availableOrgs, true)) {
                $availableOrgs[] = $orgName;
            }
        }
        sort($availableOrgs);

        $builder = $db->table('keputusan k')
            ->select(
                'k.*, pk.kode_pengajuan, pk.nama_kegiatan, pm.kode_peminjaman, pm.keperluan, ' .
                'COALESCE(pm.kode_peminjaman, pk.kode_pengajuan) AS reference, ' .
                'COALESCE(op.nama_organisasi, om.nama_organisasi) AS nama_organisasi',
                false
            )
            ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = k.id_pengajuan', 'left')
            ->join('organisasi op', 'op.id_organisasi = pk.id_organisasi', 'left')
            ->join('peminjaman_ruangan pm', 'pm.id_peminjaman = k.id_peminjaman', 'left')
            ->join('pengguna pu', 'pu.id_pengguna = pm.id_pengaju', 'left')
            ->join('organisasi om', 'om.id_organisasi = pu.id_organisasi', 'left')
            ->where('k.id_pemeriksa', $actorId);

        if ($allowedObjects !== []) {
            $builder->whereIn('k.objek_pemeriksaan', $allowedObjects);
        }
        if ($roleId === 2) {
            $builder->where('op.jenis_organisasi', 'HIMA');
        }
        if ($objekFilter !== '') {
            $builder->where('k.objek_pemeriksaan', $objekFilter);
        }
        if ($keputusanFilter !== '') {
            $builder->where('k.keputusan', $keputusanFilter);
        }
        if ($orgFilter !== '' && $roleId !== 2) {
            $builder->where('COALESCE(op.nama_organisasi, om.nama_organisasi) =', $orgFilter, false);
        }
        if ($term !== '') {
            $builder->groupStart()
                ->like('pk.kode_pengajuan', $term)
                ->orLike('pm.kode_peminjaman', $term)
                ->orLike('pk.nama_kegiatan', $term)
                ->orLike('pm.keperluan', $term)
                ->orLike('op.nama_organisasi', $term)
                ->orLike('om.nama_organisasi', $term)
                ->orLike('k.catatan_revisi', $term)
                ->groupEnd();
        }

        $orderDir = strtoupper($dir);
        if ($sort === 'nomor') {
            $builder->orderBy('reference', $orderDir)->orderBy('k.waktu_keputusan', 'DESC');
        } else {
            $builder->orderBy('k.waktu_keputusan', $orderDir)->orderBy('k.id_keputusan', $orderDir);
        }

        $page = max(1, (int) $this->request->getGet('page_riwayat'));
        $perPage = in_array((int) $this->request->getGet('per_page_riwayat'), [10, 25, 50, 100], true) ? (int) $this->request->getGet('per_page_riwayat') : 10;
        $countBuilder = clone $builder;
        $pager = service('pager');
        $pager->makeLinks($page, $perPage, $countBuilder->countAllResults(), 'si_kema', 0, 'riwayat');
        $history = $builder->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        foreach ($history as &$item) {
            $item['reference'] = $item['kode_peminjaman'] ?: $item['kode_pengajuan'];
            $item['name'] = $item['keperluan'] ?: $item['nama_kegiatan'];
            $riwayatQuery = '?' . http_build_query([
                'from'      => 'riwayat',
                'keputusan' => (int) $item['id_keputusan'],
            ]);
            $baseDetailUrl = match ($item['objek_pemeriksaan']) {
                'Peminjaman Ruangan' => base_url('pemeriksa/ruangan/' . (int) $item['id_peminjaman']),
                'Pengajuan Dana'     => $this->fundDetailUrl((int) $item['id_pengajuan']),
                'LPJ'                => $this->lpjDetailUrl((int) $item['id_pengajuan'], (string) ($item['waktu_keputusan'] ?? '')),
                default              => base_url('pemeriksa/proposal/' . (int) $item['id_pengajuan']),
            };
            $item['url'] = $baseDetailUrl === base_url('pemeriksa/tugas')
                ? $baseDetailUrl
                : $baseDetailUrl . $riwayatQuery;
        }
        unset($item);

        return view('pemeriksa/riwayat', [
            'history'         => $history,
            'roleId'          => $roleId,
            'objekFilter'     => $objekFilter,
            'keputusanFilter' => $keputusanFilter,
            'orgFilter'       => $orgFilter,
            'term'            => $term,
            'sort'            => $sort,
            'dir'             => $dir,
            'allowedObjects'  => $allowedObjects,
            'availableOrgs'   => $availableOrgs,
            'pager'          => $pager,
            'pagerGroup'     => 'riwayat',
        ]);
    }

    public function notifikasi()
    {
        $db = \Config\Database::connect();
        $builder = $db->table('notifikasi')
            ->where('id_penerima', (int) session()->get('id_pengguna'))
            ->orderBy('waktu', 'DESC');
        $page = max(1, (int) $this->request->getGet('page_notifikasi'));
        $perPage = in_array((int) $this->request->getGet('per_page_notifikasi'), [10, 25, 50, 100], true) ? (int) $this->request->getGet('per_page_notifikasi') : 10;
        $countBuilder = clone $builder;
        $pager = service('pager');
        $pager->makeLinks($page, $perPage, $countBuilder->countAllResults(), 'si_kema', 0, 'notifikasi');
        $notifications = $builder->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        return view('pemeriksa/notifikasi', ['notifications' => $notifications, 'pager' => $pager, 'pagerGroup' => 'notifikasi']);
    }

    public function bukaNotifikasi(int $id)
    {
        $db = \Config\Database::connect();
        $notification = $db->table('notifikasi')
            ->where('id_notifikasi', $id)
            ->where('id_penerima', (int) session()->get('id_pengguna'))
            ->get()
            ->getRowArray();

        if (!$notification) {
            return redirect()->to(base_url('pemeriksa/notifikasi'))
                ->with('error', 'Notifikasi tidak ditemukan.');
        }

        $db->table('notifikasi')
            ->where('id_notifikasi', $id)
            ->where('id_penerima', (int) session()->get('id_pengguna'))
            ->update(['status_baca' => 'Dibaca']);

        if (!empty($notification['id_peminjaman'])) {
            return redirect()->to(base_url('pemeriksa/ruangan/' . (int) $notification['id_peminjaman']));
        }
        if (!empty($notification['id_pengajuan']) && stripos((string) $notification['pesan'], 'LPJ') !== false) {
            $lpj = $db->table('lpj')
                ->where('id_pengajuan', (int) $notification['id_pengajuan'])
                ->where('status_verifikasi', 'Belum Diperiksa')
                ->orderBy('versi_revisi', 'DESC')
                ->orderBy('id_lpj', 'DESC')
                ->get()
                ->getRowArray();
            if ($lpj) {
                return redirect()->to(base_url('pemeriksa/lpj/' . (int) $lpj['id_lpj']));
            }
        }

        return redirect()->to(base_url('pemeriksa/tugas'));
    }

    public function proposal(int $id)
    {
        $pengajuan = $this->getProposal($id);
        $roleId    = (int) session()->get('id_role');

        if (!$pengajuan || !PemeriksaWorkflow::canViewProposal($roleId, $pengajuan['jenis_organisasi'])
            || !$this->prodiOwnsProposal($pengajuan)) {
            return redirect()->to(base_url('pemeriksa/tugas'))
                ->with('error', 'Proposal tidak ditemukan atau berada di luar kewenangan Anda.');
        }

        $riwayatCtx = $this->resolveRiwayatContext('Proposal', $id, null);
        if ($riwayatCtx['invalid']) {
            return redirect()->to(base_url('pemeriksa/riwayat'))
                ->with('error', 'Data riwayat keputusan tidak ditemukan atau bukan milik Anda.');
        }

        $db             = \Config\Database::connect();
        $rab            = $db->table('rab')->where('id_pengajuan', $id)->get()->getRowArray();
        $latestProposal = $db->table('proposal')
            ->where('id_pengajuan', $id)
            ->orderBy('versi_revisi', 'DESC')
            ->orderBy('id_proposal', 'DESC')
            ->get()
            ->getRowArray();
        $proposal = $latestProposal;
        if ($riwayatCtx['isRiwayatMode'] && !empty($riwayatCtx['decision']['waktu_keputusan'])) {
            $versionAtDecision = $db->table('proposal')
                ->where('id_pengajuan', $id)
                ->where('tanggal_unggah <=', $riwayatCtx['decision']['waktu_keputusan'])
                ->orderBy('tanggal_unggah', 'DESC')
                ->orderBy('versi_revisi', 'DESC')
                ->orderBy('id_proposal', 'DESC')
                ->get()
                ->getRowArray();
            if ($versionAtDecision) {
                $proposal = $versionAtDecision;
            }
        }
        $documents = $db->table('dokumen_pendukung')
            ->where('id_pengajuan', $id)
            ->where('id_lpj IS NULL', null, false)
            ->orderBy('id_dokumen', 'ASC')
            ->get()
            ->getResultArray();
        $room = $db->table('peminjaman_ruangan pm')
            ->select('pm.*, r.nama_ruangan, r.gedung_lokasi')
            ->join('ruangan r', 'r.id_ruangan = pm.id_ruangan', 'left')
            ->where('pm.id_pengajuan', $id)
            ->orderBy('pm.id_peminjaman', 'DESC')
            ->get()
            ->getRowArray();
        $decisions = $db->table('keputusan k')
            ->select('k.*, p.nama AS nama_pemeriksa, r.nama_role AS role_pemeriksa')
            ->join('pengguna p', 'p.id_pengguna = k.id_pemeriksa', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('k.id_pengajuan', $id)
            ->where('k.objek_pemeriksaan', 'Proposal')
            ->orderBy('k.waktu_keputusan', 'DESC')
            ->get()
            ->getResultArray();
        $history = $this->getProjectHistory($id);
        $sk = $db->table('nodin_sk')
            ->where('id_pengajuan', $id)
            ->where('id_dana IS NULL', null, false)
            ->where('jenis_dokumen', 'SK')
            ->orderBy('tanggal_terbit', 'DESC')
            ->get()
            ->getRowArray();

        $isRiwayatMode = $riwayatCtx['isRiwayatMode'];

        return view('pemeriksa/proposal', [
            'pengajuan'       => $pengajuan,
            'rab'             => $rab,
            'items'           => $rab ? $db->table('rab_item')->where('id_rab', $rab['id_rab'])->get()->getResultArray() : [],
            'proposal'        => $proposal,
            'latestProposal'  => $latestProposal,
            'documents'       => $documents,
            'room'            => $room,
            'decisions'       => $decisions,
            'history'         => $history,
            'canReview'       => !$isRiwayatMode && $this->isAssignedProposal($pengajuan),
            'canIssueSk'      => !$isRiwayatMode && $this->canIssueProposalSk($pengajuan, $sk),
            'sk'              => $sk,
            'roleId'          => $roleId,
            'isRiwayatMode'   => $isRiwayatMode,
            'riwayatDecision' => $riwayatCtx['decision'],
            'backUrl'         => $riwayatCtx['backUrl'],
            'backLabel'       => $riwayatCtx['backLabel'],
        ]);
    }

    public function ruangan(int $id)
    {
        $roleId = (int) session()->get('id_role');
        if ($roleId !== 3) {
            return $this->response->setStatusCode(403)->setBody('403 Forbidden – Wakil Rektor tidak memiliki akses detail peminjaman ruangan.');
        }
        if ($roleId === 2) {
            $body = is_file(APPPATH . 'Views/errors/403.php')
                ? view('errors/403')
                : '403 Forbidden – Prodi tidak memiliki akses detail peminjaman ruangan.';
            return $this->response->setStatusCode(403)->setBody($body);
        }

        $peminjaman = $this->getRoom($id);
        $canViewLinkedRoom = $peminjaman
            && !empty($peminjaman['jenis_organisasi'])
            && !empty($peminjaman['id_pengajuan'])
            && PemeriksaWorkflow::canViewProposal($roleId, (string) $peminjaman['jenis_organisasi']);
        if (!$peminjaman || ($roleId !== 3 && !$canViewLinkedRoom)) {
            return redirect()->to(base_url('pemeriksa/tugas'))
                ->with('error', 'Permohonan ruangan tidak ditemukan atau berada di luar kewenangan Anda.');
        }

        $riwayatCtx = $this->resolveRiwayatContext('Peminjaman Ruangan', null, $id);
        if ($riwayatCtx['invalid']) {
            return redirect()->to(base_url('pemeriksa/riwayat'))
                ->with('error', 'Data riwayat keputusan tidak ditemukan atau bukan milik Anda.');
        }

        $db = \Config\Database::connect();
        $decisions = $db->table('keputusan k')
            ->select('k.*, p.nama AS nama_pemeriksa, r.nama_role AS role_pemeriksa')
            ->join('pengguna p', 'p.id_pengguna = k.id_pemeriksa', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('k.id_peminjaman', $id)
            ->where('k.objek_pemeriksaan', 'Peminjaman Ruangan')
            ->orderBy('k.waktu_keputusan', 'DESC')
            ->get()
            ->getResultArray();
        $history = $db->table('riwayat_status')
            ->where('id_peminjaman', $id)
            ->orderBy('waktu', 'DESC')
            ->orderBy('id_riwayat', 'DESC')
            ->get()
            ->getResultArray();
        $nodin = $db->table('nodin_sk')
            ->where('id_peminjaman', $id)
            ->where('jenis_dokumen', 'Nota Dinas')
            ->orderBy('tanggal_terbit', 'DESC')
            ->get()
            ->getRowArray();

        $isRiwayatMode = $riwayatCtx['isRiwayatMode'];

        return view('pemeriksa/ruangan', [
            'peminjaman'      => $peminjaman,
            'decisions'       => $decisions,
            'history'         => $history,
            'canReview'       => !$isRiwayatMode && $roleId === 3 && in_array($peminjaman['status_peminjaman'], ['Diajukan', 'Diproses'], true),
            'canIssue'        => !$isRiwayatMode && $roleId === 3 && $peminjaman['status_peminjaman'] === 'Disetujui' && !$nodin,
            'canViewProposal' => !empty($peminjaman['id_pengajuan'])
                && PemeriksaWorkflow::canViewProposal($roleId, (string) $peminjaman['jenis_organisasi']),
            'nodin'           => $nodin,
            'isRiwayatMode'   => $isRiwayatMode,
            'riwayatDecision' => $riwayatCtx['decision'],
            'backUrl'         => $riwayatCtx['backUrl'],
            'backLabel'       => $riwayatCtx['backLabel'],
        ]);
    }

    public function dana(int $id)
    {
        $dana = $this->getFund($id);
        if (!$dana || PemeriksaWorkflow::fundReviewerRole($dana['jenis_organisasi']) !== (int) session()->get('id_role')) {
            return redirect()->to(base_url('pemeriksa/tugas'))
                ->with('error', 'Pengajuan dana tidak ditemukan atau berada di luar kewenangan Anda.');
        }

        $riwayatCtx = $this->resolveRiwayatContext('Pengajuan Dana', (int) $dana['id_pengajuan'], null);
        if ($riwayatCtx['invalid']) {
            return redirect()->to(base_url('pemeriksa/riwayat'))
                ->with('error', 'Data riwayat keputusan tidak ditemukan atau bukan milik Anda.');
        }

        $db = \Config\Database::connect();
        $decisions = $db->table('keputusan k')
            ->select('k.*, p.nama AS nama_pemeriksa, r.nama_role AS role_pemeriksa')
            ->join('pengguna p', 'p.id_pengguna = k.id_pemeriksa', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('k.id_pengajuan', (int) $dana['id_pengajuan'])
            ->where('k.objek_pemeriksaan', 'Pengajuan Dana')
            ->orderBy('k.waktu_keputusan', 'DESC')
            ->get()
            ->getResultArray();
        $history = $this->getProjectHistory((int) $dana['id_pengajuan'], 'Pengajuan Dana');
        $sk = $db->table('nodin_sk')
            ->where('id_dana', $id)
            ->where('jenis_dokumen', 'SK')
            ->orderBy('tanggal_terbit', 'DESC')
            ->get()
            ->getRowArray();

        $proposalFile = $db->table('proposal')
            ->where('id_pengajuan', (int) $dana['id_pengajuan'])
            ->orderBy('versi_revisi', 'DESC')
            ->get()
            ->getRowArray();
        $documents = $db->table('dokumen_pendukung')
            ->where('id_pengajuan', (int) $dana['id_pengajuan'])
            ->where('id_lpj IS NULL', null, false)
            ->orderBy('id_dokumen', 'ASC')
            ->get()
            ->getResultArray();

        $isRiwayatMode = $riwayatCtx['isRiwayatMode'];

        return view('pemeriksa/dana', [
            'dana'                  => $dana,
            'items'                 => $db->table('rab_item')->where('id_rab', $dana['id_rab'])->get()->getResultArray(),
            'proposalFile'          => $proposalFile,
            'documents'             => $documents,
            'decisions'             => $decisions,
            'history'               => $history,
            'canReview'             => !$isRiwayatMode && in_array($dana['status_pemeriksaan'], ['Diajukan', 'Diproses'], true),
            'canIssueSk'            => !$isRiwayatMode
                && PemeriksaWorkflow::fundReviewerRole($dana['jenis_organisasi']) === (int) session()->get('id_role')
                && $dana['status_pemeriksaan'] === 'Disetujui'
                && !$sk,
            'canRecordDisbursement' => !$isRiwayatMode
                && PemeriksaWorkflow::fundReviewerRole($dana['jenis_organisasi']) === (int) session()->get('id_role')
                && $dana['status_pemeriksaan'] === 'Disetujui'
                && ($dana['status_pencairan'] ?? '') !== 'Cair',
            'sk'                    => $sk,
            'isRiwayatMode'         => $isRiwayatMode,
            'riwayatDecision'       => $riwayatCtx['decision'],
            'backUrl'               => $riwayatCtx['backUrl'],
            'backLabel'             => $riwayatCtx['backLabel'],
        ]);
    }

    public function lpj(int $id)
    {
        $lpj = $this->getLpjReview($id);
        $roleId = (int) session()->get('id_role');
        if (!$lpj || $lpj['status_verifikasi'] === 'Draft' || !$this->canViewLpj($lpj)) {
            return redirect()->to(base_url('pemeriksa/tugas'))
                ->with('error', 'LPJ tidak ditemukan atau berada di luar kewenangan Anda.');
        }

        $idPengajuan = (int) $lpj['id_pengajuan'];
        $riwayatCtx  = $this->resolveRiwayatContext('LPJ', $idPengajuan, null);
        if ($riwayatCtx['invalid']) {
            return redirect()->to(base_url('pemeriksa/riwayat'))
                ->with('error', 'Data riwayat keputusan tidak ditemukan atau bukan milik Anda.');
        }

        $db = \Config\Database::connect();
        $documents = $db->table('dokumen_pendukung')
            ->where('id_lpj', $id)
            ->orderBy('id_dokumen', 'ASC')
            ->get()
            ->getResultArray();
        $realisasiItems = $db->table('lpj_realisasi')
            ->where('id_lpj', $id)
            ->orderBy('id_realisasi', 'ASC')
            ->get()
            ->getResultArray();
        $rab  = $db->table('rab')->where('id_pengajuan', $idPengajuan)->get()->getRowArray();
        $dana = $db->table('pengajuan_dana')->where('id_pengajuan', $idPengajuan)->orderBy('id_dana', 'DESC')->get()->getRowArray();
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
        $decisions = $db->table('keputusan k')
            ->select('k.*, p.nama AS nama_pemeriksa, r.nama_role AS role_pemeriksa')
            ->join('pengguna p', 'p.id_pengguna = k.id_pemeriksa', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('k.id_pengajuan', $idPengajuan)
            ->where('k.objek_pemeriksaan', 'LPJ')
            ->orderBy('k.waktu_keputusan', 'DESC')
            ->get()
            ->getResultArray();
        $latestLpj = $db->table('lpj')
            ->where('id_pengajuan', $idPengajuan)
            ->where('status_verifikasi !=', 'Draft')
            ->orderBy('versi_revisi', 'DESC')
            ->orderBy('id_lpj', 'DESC')
            ->get()
            ->getRowArray();
        $isRiwayatMode = $riwayatCtx['isRiwayatMode'];
        $canReview = !$isRiwayatMode
            && $latestLpj
            && (int) $latestLpj['id_lpj'] === $id
            && in_array($lpj['status_verifikasi'], ['Belum Diperiksa', 'Diproses'], true)
            && $this->isAssignedLpj($lpj);

        $previewParams = [];
        if ($isRiwayatMode) {
            $previewParams['from'] = 'riwayat';
            if (!empty($riwayatCtx['decision']['id_keputusan'])) {
                $previewParams['keputusan'] = (int) $riwayatCtx['decision']['id_keputusan'];
            }
        }
        $previewQuery = $previewParams ? '?' . http_build_query($previewParams) : '';

        return view('pemeriksa/lpj', [
            'lpj'             => $lpj,
            'latestLpj'       => $latestLpj ?: null,
            'documents'       => $documents,
            'realisasiItems'  => $realisasiItems,
            'rab'             => $rab ?: null,
            'dana'            => $dana ?: null,
            'sk'              => $sk ?: null,
            'nodin'           => $nodin ?: null,
            'decisions'       => $decisions,
            'history'         => $this->getProjectHistory($idPengajuan),
            'canReview'       => $canReview,
            'roleId'          => $roleId,
            'lpjFileInfo'     => $this->inspectUploadedPdf($lpj['file_lpj'] ?? null),
            'isRiwayatMode'   => $isRiwayatMode,
            'riwayatDecision' => $riwayatCtx['decision'],
            'backUrl'         => $riwayatCtx['backUrl'],
            'backLabel'       => $riwayatCtx['backLabel'],
            'previewQuery'    => $previewQuery,
        ]);
    }

    public function previewLpj(int $id)
    {
        $lpj    = $this->getLpjReview($id);
        $roleId = (int) session()->get('id_role');

        $backParams = [];
        if ($this->request->getGet('from') === 'riwayat') {
            $backParams['from'] = 'riwayat';
            $keputusanId = (int) $this->request->getGet('keputusan');
            if ($keputusanId > 0) {
                $backParams['keputusan'] = $keputusanId;
            }
        }
        $detailBackUrl = base_url('pemeriksa/lpj/' . $id) . ($backParams ? '?' . http_build_query($backParams) : '');

        if (!$lpj) {
            return $this->response->setStatusCode(404)->setBody(view('pemeriksa/lpj_preview', [
                'pengajuan'   => ['id_pengajuan' => 0, 'kode_pengajuan' => '-', 'nama_kegiatan' => 'Tidak Ditemukan'],
                'lpj'         => null,
                'hasFile'     => false,
                'errorType'   => 'metadata_missing',
                'fileMissing' => false,
                'fileName'    => null,
                'fileSizeKb'  => null,
                'previewUrl'  => null,
                'downloadUrl' => null,
                'backUrl'     => base_url('pemeriksa/tugas'),
            ]));
        }

        if ($lpj['status_verifikasi'] === 'Draft' || !$this->canViewLpj($lpj)) {
            return $this->response->setStatusCode(403)->setBody(view('pemeriksa/lpj_preview', [
                'pengajuan'   => ['id_pengajuan' => (int) $lpj['id_pengajuan'], 'kode_pengajuan' => '-', 'nama_kegiatan' => 'Akses Ditolak'],
                'lpj'         => null,
                'hasFile'     => false,
                'errorType'   => 'forbidden',
                'fileMissing' => false,
                'fileName'    => null,
                'fileSizeKb'  => null,
                'previewUrl'  => null,
                'downloadUrl' => null,
                'backUrl'     => base_url('pemeriksa/tugas'),
            ]));
        }

        $fileInfo   = $this->inspectUploadedPdf($lpj['file_lpj'] ?? null);
        $hasFile    = $fileInfo['status'] === 'valid';
        $errorType  = $hasFile ? null : $fileInfo['status'];
        $previewUrl = $hasFile ? base_url('pemeriksa/berkas/lpj/' . $id) . '?mode=preview' : null;
        $downloadUrl = $hasFile ? base_url('pemeriksa/lpj/' . $id . '/unduh') : null;

        return view('pemeriksa/lpj_preview', [
            'pengajuan'   => [
                'id_pengajuan'   => (int) $lpj['id_pengajuan'],
                'kode_pengajuan' => $lpj['kode_pengajuan'],
                'nama_kegiatan'  => $lpj['nama_kegiatan'],
            ],
            'lpj'         => $lpj,
            'hasFile'     => $hasFile,
            'errorType'   => $errorType,
            'fileMissing' => $errorType === 'file_missing',
            'fileName'    => $fileInfo['file_name'],
            'fileSizeKb'  => $fileInfo['size_kb'],
            'previewUrl'  => $previewUrl,
            'downloadUrl' => $downloadUrl,
            'backUrl'     => $detailBackUrl,
        ]);
    }

    public function unduhLpj(int $id)
    {
        $lpj    = $this->getLpjReview($id);
        $roleId = (int) session()->get('id_role');

        if (!$lpj) {
            return $this->response->setStatusCode(404)
                ->setContentType('text/plain', 'UTF-8')
                ->setBody('Data LPJ tidak ditemukan.');
        }

        if ($lpj['status_verifikasi'] === 'Draft' || !$this->canViewLpj($lpj)) {
            return $this->response->setStatusCode(403)
                ->setContentType('text/plain', 'UTF-8')
                ->setBody('Anda tidak memiliki hak akses untuk mengunduh dokumen LPJ ini.');
        }

        $fileInfo = $this->inspectUploadedPdf($lpj['file_lpj'] ?? null);
        if ($fileInfo['status'] === 'not_uploaded') {
            return $this->response->setStatusCode(422)
                ->setContentType('text/plain', 'UTF-8')
                ->setBody('Dokumen LPJ belum diunggah oleh Pengaju.');
        }
        if ($fileInfo['status'] === 'file_missing') {
            return $this->response->setStatusCode(404)
                ->setContentType('text/plain', 'UTF-8')
                ->setBody('File fisik dokumen LPJ tidak ditemukan di penyimpanan server.');
        }
        if ($fileInfo['status'] === 'corrupt_pdf' || empty($fileInfo['full_path'])) {
            return $this->response->setStatusCode(422)
                ->setContentType('text/plain', 'UTF-8')
                ->setBody('File bukan PDF yang valid atau rusak sehingga tidak dapat diunduh.');
        }

        $filename = 'LPJ_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $lpj['kode_pengajuan']) . '.pdf';

        $fileSize = (int) filesize($fileInfo['full_path']);
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Content-Length', (string) $fileSize)
            ->setBody((string) file_get_contents($fileInfo['full_path']));
    }

    public function putusanProposal(int $id)
    {
        return $this->simpanKeputusan('proposal', $id);
    }

    public function putusanRuangan(int $id)
    {
        return $this->simpanKeputusan('ruangan', $id);
    }

    public function putusanDana(int $id)
    {
        return $this->simpanKeputusan('dana', $id);
    }

    public function putusanLpj(int $id)
    {
        return $this->simpanKeputusan('lpj', $id);
    }

    public function terbitkanNotaDinas(int $id)
    {
        $peminjaman = $this->getRoom($id);
        if (!$peminjaman || (int) session()->get('id_role') !== 3
            || $peminjaman['status_peminjaman'] !== 'Disetujui'
        ) {
            return redirect()->to(base_url('pemeriksa/tugas'))
                ->with('error', 'Nota Dinas hanya dapat diterbitkan untuk peminjaman yang telah disetujui Fakultas/Akademik.');
        }

        $existing = \Config\Database::connect()->table('nodin_sk')
            ->where('id_peminjaman', $id)
            ->where('jenis_dokumen', 'Nota Dinas')
            ->get()
            ->getRowArray();
        if ($existing) {
            return redirect()->to(base_url('pemeriksa/ruangan/' . $id))
                ->with('error', 'Nota Dinas untuk peminjaman ini sudah diterbitkan.');
        }

        return $this->simpanDokumenResmi('Nota Dinas', [
            'id_pengajuan' => null,
            'id_peminjaman' => $id,
            'id_dana' => null,
            'id_penerbit' => (int) session()->get('id_pengguna'),
        ], $id, 'ruangan', (int) $peminjaman['id_pengaju']);
    }

    public function terbitkanSkProposal(int $id)
    {
        $roleId = (int) session()->get('id_role');
        $pengajuan = $this->getProposal($id);
        if (!$pengajuan || PemeriksaWorkflow::proposalSkIssuerRole((string) $pengajuan['jenis_organisasi']) !== $roleId
            || $pengajuan['status_pengajuan'] !== 'Disetujui'
        ) {
            return redirect()->to(base_url('pemeriksa/tugas'))
                ->with('error', 'SK proposal hanya dapat diterbitkan oleh pemeriksa akhir yang berwenang setelah proposal disetujui.');
        }

        $existing = \Config\Database::connect()->table('nodin_sk')
            ->where('id_pengajuan', $id)
            ->where('id_dana IS NULL', null, false)
            ->where('jenis_dokumen', 'SK')
            ->get()
            ->getRowArray();
        if ($existing) {
            return redirect()->to(base_url('pemeriksa/proposal/' . $id))
                ->with('error', 'SK untuk proposal ini sudah diterbitkan.');
        }

        return $this->simpanDokumenResmi('SK', [
            'id_pengajuan' => $id,
            'id_peminjaman' => null,
            'id_dana' => null,
            'id_penerbit' => (int) session()->get('id_pengguna'),
        ], $id, 'proposal', (int) $pengajuan['id_pengaju']);
    }

    public function terbitkanSkDana(int $id)
    {
        $roleId = (int) session()->get('id_role');
        $dana = $this->getFund($id);
        $proposal = $dana
            ? \Config\Database::connect()->table('pengajuan_kegiatan')->where('id_pengajuan', (int) $dana['id_pengajuan'])->get()->getRowArray()
            : null;
        if (!$dana || !$proposal || $proposal['status_pengajuan'] !== 'Disetujui'
            || PemeriksaWorkflow::fundReviewerRole($dana['jenis_organisasi']) !== $roleId
            || $dana['status_pemeriksaan'] !== 'Disetujui'
        ) {
            return redirect()->to(base_url('pemeriksa/tugas'))
                ->with('error', 'SK dana hanya dapat diterbitkan setelah proposal dan RAB disetujui.');
        }

        $existing = \Config\Database::connect()->table('nodin_sk')
            ->where('id_dana', $id)
            ->where('jenis_dokumen', 'SK')
            ->get()
            ->getRowArray();
        if ($existing) {
            return redirect()->to(base_url('pemeriksa/dana/' . $id))
                ->with('error', 'SK dana untuk pengajuan ini sudah diterbitkan.');
        }

        return $this->simpanDokumenResmi('SK', [
            'id_pengajuan' => (int) $dana['id_pengajuan'],
            'id_peminjaman' => null,
            'id_dana' => $id,
            'id_penerbit' => (int) session()->get('id_pengguna'),
        ], $id, 'dana', (int) $dana['id_pengaju']);
    }

    public function catatPencairanDana(int $id)
    {
        $roleId = (int) session()->get('id_role');
        $dana   = $this->getFund($id);
        if (!$dana || PemeriksaWorkflow::fundReviewerRole($dana['jenis_organisasi']) !== $roleId
            || $dana['status_pemeriksaan'] !== 'Disetujui'
        ) {
            return redirect()->to(base_url('pemeriksa/tugas'))
                ->with('error', 'Pencairan dana hanya dapat dicatat oleh pemeriksa dana yang berwenang setelah pengajuan dana disetujui.');
        }

        if (($dana['status_pencairan'] ?? '') === 'Cair') {
            return redirect()->to(base_url('pemeriksa/dana/' . $id))
                ->with('error', 'Pencairan dana untuk pengajuan ini sudah dicatat.');
        }

        $tanggal = trim((string) $this->request->getPost('tanggal_pencairan'));
        $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $tanggal) {
            return redirect()->back()->withInput()->with('error', 'Tanggal pencairan tidak valid.');
        }

        $nominalInput = $this->request->getPost('nominal');
        $nominal      = is_numeric($nominalInput) && (float) $nominalInput > 0
            ? round((float) $nominalInput, 2)
            : (float) $dana['nominal'];

        $db = \Config\Database::connect();
        $db->transBegin();

        $db->table('pengajuan_dana')
            ->where('id_dana', $id)
            ->update([
                'nominal'           => $nominal,
                'status_pencairan'  => 'Cair',
                'tanggal_pencairan' => $tanggal,
            ]);

        $roleName = (string) session()->get('nama_role', 'Pemeriksa');
        $db->table('riwayat_status')->insert([
            'id_pengajuan'  => (int) $dana['id_pengajuan'],
            'id_peminjaman' => null,
            'id_pelaku'     => (int) session()->get('id_pengguna'),
            'tahap_proses'  => 'Pengajuan Dana',
            'status'        => 'Cair',
            'aksi'          => $roleName . ' — Mencatat pencairan dana Rp ' . number_format($nominal, 0, ',', '.') . ' (' . $tanggal . ')',
            'waktu'         => date('Y-m-d H:i:s'),
        ]);

        $db->table('notifikasi')->insert([
            'id_penerima'   => (int) $dana['id_pengaju'],
            'id_pengajuan'  => (int) $dana['id_pengajuan'],
            'id_peminjaman' => null,
            'pesan'         => 'Dana kegiatan "' . $dana['nama_kegiatan'] . '" sebesar Rp ' . number_format($nominal, 0, ',', '.') . ' telah dicairkan pada ' . $tanggal . '.',
            'kanal'         => 'Aplikasi',
            'status_baca'   => 'Belum Dibaca',
            'waktu'         => date('Y-m-d H:i:s'),
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Gagal mencatat pencairan dana. Silakan coba lagi.');
        }
        $db->transCommit();

        return redirect()->to(base_url('pemeriksa/dana/' . $id))
            ->with('success', 'Pencairan dana berhasil dicatat.');
    }

    public function berkas(string $type, int $id)
    {
        $db = \Config\Database::connect();
        $relativePath = null;
        $downloadName = 'dokumen.pdf';
        $roleId = (int) session()->get('id_role');

        if ($type === 'proposal') {
            $row = $db->table('proposal pr')
                ->select('pr.file_proposal, pk.kode_pengajuan, o.jenis_organisasi')
                ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = pr.id_pengajuan', 'inner')
                ->join('organisasi o', 'o.id_organisasi = pk.id_organisasi', 'inner')
                ->where('pr.id_proposal', $id)
                ->get()
                ->getRowArray();
            if ($row && PemeriksaWorkflow::canViewProposal($roleId, $row['jenis_organisasi'])) {
                $relativePath = $row['file_proposal'];
                $downloadName = 'Proposal_' . $row['kode_pengajuan'] . '.pdf';
            }
        } elseif ($type === 'pendukung') {
            $row = $db->table('dokumen_pendukung dp')
                ->select('dp.path_file, dp.nama_file, o.jenis_organisasi')
                ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = dp.id_pengajuan', 'inner')
                ->join('organisasi o', 'o.id_organisasi = pk.id_organisasi', 'inner')
                ->where('dp.id_dokumen', $id)
                ->where('dp.id_lpj IS NULL', null, false)
                ->get()
                ->getRowArray();
            if ($row && PemeriksaWorkflow::canViewProposal($roleId, $row['jenis_organisasi'])) {
                $relativePath = $row['path_file'];
                $downloadName = $row['nama_file'] ?: $downloadName;
            }
        } elseif ($type === 'lpj') {
            $row = $this->getLpjReview($id);
            if ($row && $row['status_verifikasi'] !== 'Draft' && $this->canViewLpj($row)) {
                if (empty($row['file_lpj'])) {
                    return $this->response->setStatusCode(422)
                        ->setContentType('text/plain', 'UTF-8')
                        ->setBody('Dokumen LPJ belum diunggah oleh Pengaju.');
                }
                $relativePath = $row['file_lpj'];
                $downloadName = 'LPJ_' . preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $row['kode_pengajuan']) . '.pdf';
            }
        } elseif ($type === 'lpj-pendukung') {
            $row = $db->table('dokumen_pendukung dp')
                ->select('dp.path_file, dp.nama_file, o.jenis_organisasi')
                ->join('lpj l', 'l.id_lpj = dp.id_lpj', 'inner')
                ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = l.id_pengajuan', 'inner')
                ->join('organisasi o', 'o.id_organisasi = pk.id_organisasi', 'inner')
                ->where('dp.id_dokumen', $id)
                ->where('dp.id_lpj IS NOT NULL', null, false)
                ->get()
                ->getRowArray();
            if ($row && PemeriksaWorkflow::lpjReviewerRole($row['jenis_organisasi']) === $roleId) {
                $relativePath = $row['path_file'];
                $downloadName = $row['nama_file'] ?: $downloadName;
            }
        } elseif ($type === 'nodin-sk') {
            $row = $db->table('nodin_sk ns')
                ->select(
                    'ns.file_dokumen, ns.nomor_dokumen, pk.id_organisasi AS proposal_org, ' .
                    'op.jenis_organisasi AS proposal_type, om.jenis_organisasi AS room_type, ' .
                    'pm.id_peminjaman AS linked_room, opr.jenis_organisasi AS room_proposal_type'
                )
                ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = ns.id_pengajuan', 'left')
                ->join('organisasi op', 'op.id_organisasi = pk.id_organisasi', 'left')
                ->join('peminjaman_ruangan pm', 'pm.id_peminjaman = ns.id_peminjaman', 'left')
                ->join('pengajuan_kegiatan pkr', 'pkr.id_pengajuan = pm.id_pengajuan', 'left')
                ->join('organisasi opr', 'opr.id_organisasi = pkr.id_organisasi', 'left')
                ->join('pengguna pu', 'pu.id_pengguna = pm.id_pengaju', 'left')
                ->join('organisasi om', 'om.id_organisasi = pu.id_organisasi', 'left')
                ->where('ns.id_dokumen_admin', $id)
                ->get()
                ->getRowArray();
            $canView = $row && (
                (!empty($row['proposal_type']) && PemeriksaWorkflow::canViewProposal($roleId, $row['proposal_type']))
                || (!empty($row['linked_room']) && $roleId === 3)
                || (!empty($row['linked_room'])
                    && !empty($row['room_proposal_type'])
                    && PemeriksaWorkflow::canViewProposal($roleId, $row['room_proposal_type']))
            );
            if ($canView) {
                $relativePath = $row['file_dokumen'];
                $downloadName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $row['nomor_dokumen']) . '.pdf';
            }
        }

        $uploadRoot = realpath(WRITEPATH . 'uploads');
        $fullPath = $relativePath !== null
            ? realpath(WRITEPATH . ltrim((string) $relativePath, '/\\'))
            : false;
        $prefix = $uploadRoot ? $uploadRoot . DIRECTORY_SEPARATOR : '';

        if (!$uploadRoot || !$fullPath || !is_file($fullPath)
            || strncasecmp($fullPath, $prefix, strlen($prefix)) !== 0
        ) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Berkas tidak ditemukan.');
        }

        if ($this->request->getGet('mode') === 'preview') {
            $ext  = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'pdf'         => 'application/pdf',
                'jpg', 'jpeg' => 'image/jpeg',
                'png'         => 'image/png',
                default       => null,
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

                $safeName    = str_replace('"', '', $downloadName);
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
     * @return list<array<string, mixed>>
     */
    private function inboxContextQuery(string $term, string $type, string $status, string $org, string $sort, string $dir): string
    {
        $roleId = (int) session()->get('id_role');
        $params = array_filter([
            'q' => $term,
            'jenis' => $type,
            'status' => $status,
            'org' => $roleId === 2 ? '' : $org,
            'sort' => $sort,
            'dir' => $dir,
        ], static fn ($value): bool => $value !== '');
        return $params ? '?' . http_build_query($params) : '';
    }

    private function inboxContextQueryFromRequest(): string
    {
        $roleId = (int) session()->get('id_role');
        $params = array_filter([
            'q' => trim((string) $this->request->getGet('q')),
            'jenis' => trim((string) $this->request->getGet('jenis')),
            'status' => trim((string) $this->request->getGet('status')),
            'org' => $roleId === 2 ? '' : trim((string) $this->request->getGet('org')),
            'sort' => in_array($this->request->getGet('sort'), ['nomor', 'waktu'], true) ? $this->request->getGet('sort') : 'waktu',
            'dir' => in_array($this->request->getGet('dir'), ['asc', 'desc'], true) ? $this->request->getGet('dir') : 'desc',
        ], static fn ($value): bool => $value !== '');
        return $params ? '?' . http_build_query($params) : '';
    }

    private function getPendingTasks(string $type = ''): array
    {
        $roleId = (int) session()->get('id_role');
        $db     = \Config\Database::connect();
        $tasks  = [];

        if ($type === '' || $type === 'proposal') {
            $types = $this->proposalTypesForRole($roleId);
            $stage = $roleId === 3
                ? ['Fakultas/Akademik', 'Fakultas', 'Pemeriksa 2', 'Pelaksanaan']
                : [PemeriksaWorkflow::stageForRole($roleId) ?? ''];
            $proposalStatuses = $roleId === 3
                ? ['Diajukan', 'Diproses', 'Disetujui']
                : ['Diajukan', 'Diproses'];

            if ($types !== []) {
                $query = $db->table('pengajuan_kegiatan pk')
                    ->select('pk.*, o.nama_organisasi, o.jenis_organisasi, o.prodi_fakultas_induk, u.nama AS nama_pengaju, rab.total_anggaran')
                    ->join('organisasi o', 'o.id_organisasi = pk.id_organisasi', 'inner')
                    ->join('pengguna u', 'u.id_pengguna = pk.id_pengaju', 'inner')
                    ->join('rab', 'rab.id_pengajuan = pk.id_pengajuan', 'left')
                    ->whereIn('pk.status_pengajuan', $proposalStatuses)
                    ->whereIn('pk.tahap_saat_ini', $stage)
                    ->whereIn('o.jenis_organisasi', $types)
                    ->orderBy('pk.waktu_submit', 'DESC')
                    ->orderBy('pk.id_pengajuan', 'DESC');

                if ($roleId === 2) {
                    $query->join('pengguna pp', 'pp.id_pengguna = ' . (int) session()->get('id_pengguna'), 'inner', false)
                        ->join('organisasi op', 'op.id_organisasi = pp.id_organisasi', 'inner')
                        ->where('o.id_induk', 'op.id_organisasi', false);
                }

                $rows = $query->get()->getResultArray();

                foreach ($rows as $row) {
                    $tasks[] = [
                        'type'         => 'proposal',
                        'label'        => 'Proposal',
                        'id'           => (int) $row['id_pengajuan'],
                        'reference'    => $row['kode_pengajuan'],
                        'name'         => $row['nama_kegiatan'],
                        'organization' => $row['nama_organisasi'],
                        'submitter'    => $row['nama_pengaju'],
                        'status'       => $row['status_pengajuan'],
                        'amount'       => (float) ($row['total_anggaran'] ?? 0),
                        'date'         => $row['waktu_submit'] ?? $row['created_at'],
                        'url'          => base_url('pemeriksa/proposal/' . (int) $row['id_pengajuan']),
                    ];
                }
            }
        }

        if (($type === '' || $type === 'ruangan') && $roleId === 3) {
            $rows = $db->table('peminjaman_ruangan pm')
                ->select('pm.*, r.nama_ruangan, p.nama AS nama_pengaju, o.nama_organisasi')
                ->join('ruangan r', 'r.id_ruangan = pm.id_ruangan', 'left')
                ->join('pengguna p', 'p.id_pengguna = pm.id_pengaju', 'inner')
                ->join('organisasi o', 'o.id_organisasi = p.id_organisasi', 'left')
                ->whereIn('pm.status_peminjaman', ['Diajukan', 'Diproses'])
                ->orderBy('pm.id_peminjaman', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $tasks[] = [
                    'type'         => 'ruangan',
                    'label'        => 'Peminjaman Ruangan',
                    'id'           => (int) $row['id_peminjaman'],
                    'reference'    => $row['kode_peminjaman'],
                    'name'         => $row['nama_ruangan'] ?: $row['keperluan'],
                    'organization' => $row['nama_organisasi'] ?? '-',
                    'submitter'    => $row['nama_pengaju'],
                    'status'       => $row['status_peminjaman'],
                    'amount'       => 0,
                    'date'         => $row['tanggal_pinjam'],
                    'url'          => base_url('pemeriksa/ruangan/' . (int) $row['id_peminjaman']),
                ];
            }
        }

        $includeStandaloneDana = false;
        if ($includeStandaloneDana && $type === 'dana' && in_array($roleId, [3, 4], true)) {
            $fundTypes = $roleId === 4
                ? ['UKM Universitas', 'DEMA Universitas']
                : ['HIMA', 'UKM Fakultas', 'DEMA Fakultas'];
            $rows = $db->table('pengajuan_dana d')
                ->select(
                    'd.*, pk.kode_pengajuan, pk.nama_kegiatan, pk.waktu_submit, ' .
                    'o.nama_organisasi, o.jenis_organisasi, u.nama AS nama_pengaju'
                )
                ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = d.id_pengajuan', 'inner')
                ->join('organisasi o', 'o.id_organisasi = pk.id_organisasi', 'inner')
                ->join('pengguna u', 'u.id_pengguna = pk.id_pengaju', 'inner')
                ->whereIn('d.status_pemeriksaan', ['Diajukan', 'Diproses'])
                ->where('pk.status_pengajuan', 'Disetujui')
                ->whereIn('o.jenis_organisasi', $fundTypes)
                ->orderBy('d.id_dana', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $tasks[] = [
                    'type'         => 'dana',
                    'label'        => 'Pengajuan Dana',
                    'id'           => (int) $row['id_dana'],
                    'reference'    => $row['kode_pengajuan'],
                    'name'         => $row['nama_kegiatan'],
                    'organization' => $row['nama_organisasi'],
                    'submitter'    => $row['nama_pengaju'],
                    'status'       => $row['status_pemeriksaan'],
                    'amount'       => (float) $row['nominal'],
                    'date'         => $row['waktu_submit'],
                    'url'          => base_url('pemeriksa/dana/' . (int) $row['id_dana']),
                ];
            }
        }

        if (($type === '' || $type === 'lpj') && in_array($roleId, [2, 3, 4], true)) {
            $lpjTypes = match ($roleId) {
                2 => ['HIMA'],
                3 => ['HIMA', 'UKM Fakultas', 'DEMA Fakultas'],
                4 => ['UKM Universitas', 'DEMA Universitas'],
            };
            $rows = $db->table('lpj l')
                ->select(
                    'l.*, pk.kode_pengajuan, pk.nama_kegiatan, pk.waktu_submit, ' .
                    'pk.id_organisasi, pk.tahap_saat_ini, pk.status_pengajuan, ' .
                    'o.nama_organisasi, o.jenis_organisasi, o.id_induk AS hima_prodi_id, o.prodi_fakultas_induk, ' .
                    'prodi.id_induk AS hima_fakultas_id, u.nama AS nama_pengaju'
                )
                ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = l.id_pengajuan', 'inner')
                ->join('organisasi o', 'o.id_organisasi = pk.id_organisasi', 'inner')
                ->join('organisasi prodi', 'prodi.id_organisasi = o.id_induk', 'left')
                ->join('pengguna u', 'u.id_pengguna = pk.id_pengaju', 'inner')
                ->whereIn('l.status_verifikasi', ['Belum Diperiksa', 'Diproses'])
                ->where('l.id_lpj = (SELECT l2.id_lpj FROM lpj l2 WHERE l2.id_pengajuan = l.id_pengajuan ORDER BY l2.versi_revisi DESC, l2.id_lpj DESC LIMIT 1)', null, false)
                ->whereIn('o.jenis_organisasi', $lpjTypes)
                ->orderBy('l.tanggal_unggah', 'DESC')
                ->orderBy('l.id_lpj', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                if (!$this->lpjBelongsToReviewer($row, $roleId)) {
                    continue;
                }
                $tasks[] = [
                    'type'         => 'lpj',
                    'label'        => 'LPJ',
                    'id'           => (int) $row['id_lpj'],
                    'reference'    => $row['kode_pengajuan'],
                    'name'         => $row['nama_kegiatan'],
                    'organization' => $row['nama_organisasi'],
                    'submitter'    => $row['nama_pengaju'],
                    'status'       => $row['status_verifikasi'],
                    'amount'       => 0,
                    'date'         => $row['tanggal_unggah'],
                    'url'          => base_url('pemeriksa/lpj/' . (int) $row['id_lpj']),
                ];
            }
        }

        usort($tasks, static fn (array $a, array $b): int => strcmp((string) $b['date'], (string) $a['date']));

        return $tasks;
    }

    private function simpanKeputusan(string $type, int $id)
    {
        if (strtolower(trim((string) $this->request->getGetPost('from'))) === 'riwayat') {
            return redirect()->to(base_url('pemeriksa/riwayat'))
                ->with('error', 'Halaman riwayat pemeriksaan bersifat baca-saja dan tidak dapat mengirim keputusan baru.');
        }

        $action = trim((string) $this->request->getPost('keputusan'));
        $note   = trim((string) $this->request->getPost('catatan'));

        if (!in_array($action, ['Setuju', 'Tolak', 'Revisi'], true)) {
            return redirect()->back()->withInput()->with('error', 'Pilih keputusan yang valid.');
        }
        if (in_array($action, ['Tolak', 'Revisi'], true) && $note === '') {
            return redirect()->back()->withInput()->with('error', 'Catatan wajib diisi untuk penolakan atau permintaan revisi.');
        }

        $target = $this->getReviewTarget($type, $id);
        if (!$target || !$target['assigned']) {
            return redirect()->to(base_url('pemeriksa/tugas'))
                ->with('error', 'Tugas sudah diproses atau bukan kewenangan Anda.');
        }

        $config = match ($type) {
            'proposal' => ['table' => 'pengajuan_kegiatan', 'key' => 'id_pengajuan'],
            'ruangan'  => ['table' => 'peminjaman_ruangan', 'key' => 'id_peminjaman'],
            'dana'     => ['table' => 'pengajuan_dana', 'key' => 'id_dana'],
            'lpj'      => ['table' => 'lpj', 'key' => 'id_lpj'],
            default    => null,
        };
        if ($config === null) {
            return redirect()->to(base_url('pemeriksa/tugas'))->with('error', 'Jenis pemeriksaan tidak valid.');
        }

        $db = \Config\Database::connect();
        $db->transBegin();
        $locked = $db->query(
            'SELECT * FROM `' . $config['table'] . '` WHERE `' . $config['key'] . '` = ? FOR UPDATE',
            [$id]
        )->getRowArray();

        $target = $locked ? $this->getReviewTarget($type, $id) : null;
        if (!$target || !$target['assigned']) {
            $db->transRollback();
            return redirect()->to(base_url('pemeriksa/tugas'))
                ->with('error', 'Tugas telah berubah atau sudah diproses. Muat ulang daftar tugas.');
        }

        if ($type === 'ruangan' && $action === 'Setuju' && $this->roomHasConflict($target['row'])) {
            $db->transRollback();
            return redirect()->back()
                ->withInput()
                ->with('error', 'Jadwal berbenturan dengan agenda ruangan lain. Minta revisi atau tolak permohonan ini.');
        }

        $roleId   = (int) session()->get('id_role');
        $roleName = (string) session()->get('nama_role', 'Pemeriksa');
        $actorId  = (int) session()->get('id_pengguna');
        $object   = match ($type) {
            'proposal' => 'Proposal',
            'ruangan'  => 'Peminjaman Ruangan',
            'dana'     => 'Pengajuan Dana',
            'lpj'      => 'LPJ',
        };

        $decisionData = [
            'id_pengajuan'      => $type === 'ruangan' ? null : (int) $target['row']['id_pengajuan'],
            'id_peminjaman'    => $type === 'ruangan' ? $id : null,
            'id_pemeriksa'     => $actorId,
            'objek_pemeriksaan' => $object,
            'keputusan'        => $action,
            'catatan_revisi'   => $note !== '' ? $note : null,
        ];
        if (!$db->table('keputusan')->insert($decisionData)) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Keputusan tidak berhasil disimpan.');
        }

        $status = $this->decisionStatus($action);
        $historyStage = $type === 'dana' ? 'Pengajuan Dana' : $roleName;
        $historyIdPengajuan = null;
        $historyIdPeminjaman = null;
        $notificationText = '';
        $nextRole = null;

        if ($type === 'proposal') {
            $historyIdPengajuan = $id;
            if ($action === 'Setuju') {
                $transition = PemeriksaWorkflow::afterProposalApproval($roleId, $target['row']['jenis_organisasi']);
                $status = $transition['status'];
                $update = [
                    'status_pengajuan' => $transition['status'],
                    'tahap_saat_ini'   => $transition['stage'],
                ];
                $nextRole = $transition['nextRole'];
                if ($transition['final']) {
                    $db->table('rab')->where('id_pengajuan', $id)->update(['status_kesesuaian' => 'Sesuai']);
                }
            } else {
                $update = [
                    'status_pengajuan' => $status,
                    'tahap_saat_ini'   => PemeriksaWorkflow::stageForRole($roleId),
                ];
                if ($action === 'Revisi') {
                    $db->table('rab')->where('id_pengajuan', $id)->update(['status_kesesuaian' => 'Perlu Revisi']);
                }
            }
            $db->table('pengajuan_kegiatan')->where('id_pengajuan', $id)->update($update);

            $notificationText = match ($action) {
                'Setuju' => $nextRole
                    ? 'Pemeriksaan Prodi selesai. Proposal "' . $target['row']['nama_kegiatan'] . '" diteruskan ke Fakultas/Akademik.'
                    : 'Proposal "' . $target['row']['nama_kegiatan'] . '" telah disetujui.',
                'Revisi' => 'Proposal "' . $target['row']['nama_kegiatan'] . '" perlu direvisi. Periksa catatan pemeriksa.',
                default  => 'Proposal "' . $target['row']['nama_kegiatan'] . '" ditolak. Periksa catatan pemeriksa.',
            };
        } elseif ($type === 'ruangan') {
            $historyIdPeminjaman = $id;
            $db->table('peminjaman_ruangan')
                ->where('id_peminjaman', $id)
                ->update([
                    'status_peminjaman' => $status,
                    'status_ketersediaan' => match ($action) {
                        'Setuju' => 'Tersedia',
                        'Tolak'  => 'Tidak Tersedia',
                        default  => 'Belum Dicek',
                    },
                ]);
            $notificationText = match ($action) {
                'Setuju' => 'Peminjaman ruangan "' . $target['row']['kode_peminjaman'] . '" telah disetujui.',
                'Revisi' => 'Peminjaman ruangan "' . $target['row']['kode_peminjaman'] . '" perlu direvisi. Periksa catatan pemeriksa.',
                default  => 'Peminjaman ruangan "' . $target['row']['kode_peminjaman'] . '" ditolak. Periksa catatan pemeriksa.',
            };
        } elseif ($type === 'lpj') {
            $historyIdPengajuan = (int) $target['row']['id_pengajuan'];
            if ($action === 'Setuju') {
                $transition = PemeriksaWorkflow::afterLpjApproval($roleId, $target['row']['jenis_organisasi']);
                $status = $transition['lpjStatus'];
                $nextRole = $transition['nextRole'];
                $db->table('lpj')
                    ->where('id_lpj', $id)
                    ->update(['status_verifikasi' => $transition['lpjStatus']]);
                $db->table('pengajuan_kegiatan')
                    ->where('id_pengajuan', $historyIdPengajuan)
                    ->update([
                        'status_pengajuan' => $transition['status'],
                        'tahap_saat_ini'   => $transition['stage'],
                    ]);
            } else {
                $db->table('lpj')
                    ->where('id_lpj', $id)
                    ->update(['status_verifikasi' => $status]);
                $db->table('pengajuan_kegiatan')
                    ->where('id_pengajuan', $historyIdPengajuan)
                    ->update(['tahap_saat_ini' => 'LPJ']);
            }
            $notificationText = match ($action) {
                'Setuju' => $nextRole
                    ? 'Pemeriksaan LPJ oleh Prodi selesai. LPJ kegiatan "' . $target['row']['nama_kegiatan'] . '" diteruskan ke Fakultas/Akademik.'
                    : 'LPJ kegiatan "' . $target['row']['nama_kegiatan'] . '" telah disetujui.',
                'Revisi' => 'LPJ kegiatan "' . $target['row']['nama_kegiatan'] . '" perlu direvisi. Periksa catatan pemeriksa.',
                default  => 'LPJ kegiatan "' . $target['row']['nama_kegiatan'] . '" ditolak. Periksa catatan pemeriksa.',
            };
        } else {
            $historyIdPengajuan = (int) $target['row']['id_pengajuan'];
            $db->table('pengajuan_dana')
                ->where('id_dana', $id)
                ->update(['status_pemeriksaan' => $status]);
            $notificationText = match ($action) {
                'Setuju' => 'Pengajuan dana untuk "' . $target['row']['nama_kegiatan'] . '" telah disetujui.',
                'Revisi' => 'Pengajuan dana untuk "' . $target['row']['nama_kegiatan'] . '" perlu direvisi. Periksa catatan pemeriksa.',
                default  => 'Pengajuan dana untuk "' . $target['row']['nama_kegiatan'] . '" ditolak. Periksa catatan pemeriksa.',
            };
        }

        $objectLabel = $type === 'lpj' ? 'LPJ' : strtolower($object);
        $historyAction = $roleName . ' — ' . match ($action) {
            'Setuju' => $nextRole ? 'Menyetujui dan meneruskan ke Fakultas/Akademik' : 'Menyetujui ' . $objectLabel,
            'Revisi' => 'Meminta revisi ' . $objectLabel,
            default  => 'Menolak ' . $objectLabel,
        };
        $historyStatus = $type === 'proposal' && $action === 'Setuju' && $nextRole
            ? 'Diproses'
            : $status;

        $db->table('riwayat_status')->insert([
            'id_pengajuan'  => $historyIdPengajuan,
            'id_peminjaman' => $historyIdPeminjaman,
            'id_pelaku'     => $actorId,
            'tahap_proses'  => $historyStage,
            'status'        => $historyStatus,
            'aksi'          => $historyAction,
            'waktu'         => date('Y-m-d H:i:s'),
        ]);

        $submitterId = (int) $target['row']['id_pengaju'];
        $db->table('notifikasi')->insert([
            'id_penerima'   => $submitterId,
            'id_pengajuan'  => $historyIdPengajuan,
            'id_peminjaman' => $historyIdPeminjaman,
            'pesan'         => $notificationText,
            'kanal'         => 'Aplikasi',
            'status_baca'   => 'Belum Dibaca',
            'waktu'         => date('Y-m-d H:i:s'),
        ]);

        if ($nextRole !== null && $type === 'proposal') {
            $this->notifyRole(
                $nextRole,
                'Proposal "' . $target['row']['nama_kegiatan'] . '" (' . $target['row']['kode_pengajuan'] . ') menunggu pemeriksaan Fakultas/Akademik.',
                $id
            );
        }
        if ($nextRole !== null && $type === 'lpj') {
            $facultyId = $this->resolveLpjFacultyId($target['row']);
            $this->notifyRole(
                $nextRole,
                'LPJ kegiatan "' . $target['row']['nama_kegiatan'] . '" (' . $target['row']['kode_pengajuan'] . ') menunggu pemeriksaan Fakultas/Akademik.',
                $historyIdPengajuan,
                $facultyId
            );
        }

        if ($db->transStatus() === false) {
            $db->transRollback();
            return redirect()->back()->withInput()->with('error', 'Keputusan gagal diproses. Silakan coba lagi.');
        }
        $db->transCommit();

        $detailUrl = match ($type) {
            'proposal' => base_url('pemeriksa/proposal/' . $id),
            'ruangan'  => base_url('pemeriksa/ruangan/' . $id),
            'dana'     => base_url('pemeriksa/dana/' . $id),
            'lpj'      => base_url('pemeriksa/lpj/' . $id),
        };

        return redirect()->to($detailUrl)->with('success', 'Keputusan berhasil disimpan.');
    }

    private function simpanDokumenResmi(string $kind, array $document, int $targetId, string $targetType, int $submitterId)
    {
        $number = trim((string) $this->request->getPost('nomor_dokumen'));
        $date   = trim((string) $this->request->getPost('tanggal_terbit'));

        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9\/.-]{2,99}$/', $number)) {
            return redirect()->back()->withInput()->with('error', 'Nomor dokumen wajib diisi dengan format yang valid.');
        }
        $parsedDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
            return redirect()->back()->withInput()->with('error', 'Tanggal terbit tidak valid.');
        }

        $db = \Config\Database::connect();
        if ($db->table('nodin_sk')->where('nomor_dokumen', $number)->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', 'Nomor dokumen sudah digunakan.');
        }

        $upload = $this->storeOfficialPdf();
        if ($upload['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $upload['error']);
        }

        $document['jenis_dokumen'] = $kind;
        $document['nomor_dokumen'] = $number;
        $document['tanggal_terbit'] = $date;
        $document['file_dokumen']  = $upload['path'];
        $document['tanggal_diterima'] = null;

        $db->transBegin();
        if (!$db->table('nodin_sk')->insert($document)) {
            $db->transRollback();
            $this->removeUploadedFile($upload['absolute_path']);
            return redirect()->back()->withInput()->with('error', 'Dokumen resmi gagal diterbitkan.');
        }

        $historyIdPengajuan = $document['id_pengajuan'];
        $historyIdPeminjaman = $document['id_peminjaman'];
        $db->table('riwayat_status')->insert([
            'id_pengajuan'  => $historyIdPengajuan,
            'id_peminjaman' => $historyIdPeminjaman,
            'id_pelaku'     => (int) session()->get('id_pengguna'),
            'tahap_proses'  => $targetType === 'dana'
                ? 'Pengajuan Dana'
                : (string) session()->get('nama_role', 'Pemeriksa'),
            'status'        => 'Dokumen Terbit',
            'aksi'          => session()->get('nama_role', 'Pemeriksa') . ' — Menerbitkan ' . $kind . ' ' . $number,
            'waktu'         => date('Y-m-d H:i:s'),
        ]);
        $db->table('notifikasi')->insert([
            'id_penerima'   => $submitterId,
            'id_pengajuan'  => $historyIdPengajuan,
            'id_peminjaman' => $historyIdPeminjaman,
            'pesan'         => $kind . ' nomor ' . $number . ' telah diterbitkan dan dapat diunduh.',
            'kanal'         => 'Aplikasi',
            'status_baca'   => 'Belum Dibaca',
            'waktu'         => date('Y-m-d H:i:s'),
        ]);

        if ($db->transStatus() === false) {
            $db->transRollback();
            $this->removeUploadedFile($upload['absolute_path']);
            return redirect()->back()->withInput()->with('error', 'Penerbitan dokumen gagal. Silakan coba lagi.');
        }
        $db->transCommit();

        $url = match ($targetType) {
            'proposal' => base_url('pemeriksa/proposal/' . $targetId),
            'ruangan'  => base_url('pemeriksa/ruangan/' . $targetId),
            'dana'     => base_url('pemeriksa/dana/' . $targetId),
        };

        return redirect()->to($url)->with('success', $kind . ' berhasil diterbitkan.');
    }

    /**
     * @return array{path: ?string, absolute_path: ?string, error: ?string}
     */
    private function storeOfficialPdf(): array
    {
        $file = $this->request->getFile('file_dokumen');
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['path' => null, 'absolute_path' => null, 'error' => null];
        }
        if (!$file->isValid()) {
            return ['path' => null, 'absolute_path' => null, 'error' => 'File dokumen gagal diunggah: ' . $file->getErrorString()];
        }

        $extension = strtolower($file->getClientExtension());
        $mime      = strtolower((string) $file->getMimeType());
        if ($extension !== 'pdf' || !in_array($mime, ['application/pdf', 'application/x-pdf', 'application/octet-stream'], true)) {
            return ['path' => null, 'absolute_path' => null, 'error' => 'Lampiran dokumen resmi harus berupa PDF.'];
        }
        if ($file->getSize() > 10 * 1024 * 1024) {
            return ['path' => null, 'absolute_path' => null, 'error' => 'Ukuran PDF maksimal 10 MB.'];
        }

        $directory = WRITEPATH . 'uploads/dokumen-pemeriksa';
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            return ['path' => null, 'absolute_path' => null, 'error' => 'Folder penyimpanan dokumen tidak dapat dibuat.'];
        }

        $name = $file->getRandomName();
        $file->move($directory, $name);

        return [
            'path'          => 'uploads/dokumen-pemeriksa/' . $name,
            'absolute_path' => $directory . DIRECTORY_SEPARATOR . $name,
            'error'         => null,
        ];
    }

    private function removeUploadedFile(?string $path): void
    {
        if ($path !== null && is_file($path) && !unlink($path)) {
            log_message('error', 'Unable to remove an orphaned official document file: {path}', ['path' => $path]);
        }
    }

    private function getReviewTarget(string $type, int $id): ?array
    {
        if ($type === 'proposal') {
            $row = $this->getProposal($id);
            if (!$row) {
                return null;
            }
            return [
                'row'      => $row,
                'assigned' => $this->isAssignedProposal($row),
            ];
        }
        if ($type === 'ruangan') {
            $row = $this->getRoom($id);
            if (!$row) {
                return null;
            }
            return [
                'row'      => $row,
                'assigned' => (int) session()->get('id_role') === 3
                    && in_array($row['status_peminjaman'], ['Diajukan', 'Diproses'], true),
            ];
        }
        if ($type === 'dana') {
            $row = $this->getFund($id);
            if (!$row) {
                return null;
            }
            return [
                'row'      => $row,
                'assigned' => PemeriksaWorkflow::fundReviewerRole($row['jenis_organisasi']) === (int) session()->get('id_role')
                    && in_array($row['status_pemeriksaan'], ['Diajukan', 'Diproses'], true),
            ];
        }
        if ($type === 'lpj') {
            $row = $this->getLpjReview($id);
            if (!$row) {
                return null;
            }
            $latestLpj = \Config\Database::connect()->table('lpj')
                ->where('id_pengajuan', (int) $row['id_pengajuan'])
                ->orderBy('versi_revisi', 'DESC')
                ->orderBy('id_lpj', 'DESC')
                ->get()
                ->getRowArray();

            return [
                'row'      => $row,
                'assigned' => $this->isAssignedLpj($row)
                    && in_array($row['status_verifikasi'], ['Belum Diperiksa', 'Diproses'], true)
                    && $latestLpj
                    && (int) $latestLpj['id_lpj'] === $id,
            ];
        }

        return null;
    }

    private function getProposal(int $id): ?array
    {
        $row = \Config\Database::connect()
            ->table('pengajuan_kegiatan pk')
            ->select(
                'pk.*, o.nama_organisasi, o.jenis_organisasi, o.prodi_fakultas_induk, ' .
                'u.nama AS nama_pengaju'
            )
            ->join('organisasi o', 'o.id_organisasi = pk.id_organisasi', 'inner')
            ->join('pengguna u', 'u.id_pengguna = pk.id_pengaju', 'inner')
            ->where('pk.id_pengajuan', $id)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    private function getRoom(int $id): ?array
    {
        $row = \Config\Database::connect()
            ->table('peminjaman_ruangan pm')
            ->select(
                'pm.*, r.nama_ruangan, r.gedung_lokasi, r.kapasitas, ' .
                'p.nama AS nama_pengaju, p.id_organisasi, o.nama_organisasi, o.jenis_organisasi, ' .
                'pk.nama_kegiatan, pk.kode_pengajuan'
            )
            ->join('ruangan r', 'r.id_ruangan = pm.id_ruangan', 'left')
            ->join('pengguna p', 'p.id_pengguna = pm.id_pengaju', 'inner')
            ->join('organisasi o', 'o.id_organisasi = p.id_organisasi', 'left')
            ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = pm.id_pengajuan', 'left')
            ->where('pm.id_peminjaman', $id)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    private function getFund(int $id): ?array
    {
        $row = \Config\Database::connect()
            ->table('pengajuan_dana d')
            ->select(
                'd.*, pk.kode_pengajuan, pk.nama_kegiatan, pk.tanggal_kegiatan, pk.lokasi_kegiatan, ' .
                'pk.deskripsi_konsep, pk.status_pengajuan, pk.tahap_saat_ini, pk.id_pengaju, ' .
                'o.nama_organisasi, o.jenis_organisasi, o.prodi_fakultas_induk, u.nama AS nama_pengaju, ' .
                'rb.total_anggaran, rb.status_kesesuaian'
            )
            ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = d.id_pengajuan', 'inner')
            ->join('organisasi o', 'o.id_organisasi = pk.id_organisasi', 'inner')
            ->join('pengguna u', 'u.id_pengguna = pk.id_pengaju', 'inner')
            ->join('rab rb', 'rb.id_rab = d.id_rab', 'left')
            ->where('d.id_dana', $id)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    private function getLpjReview(int $id): ?array
    {
        $row = \Config\Database::connect()
            ->table('lpj l')
            ->select(
                'l.*, pk.kode_pengajuan, pk.nama_kegiatan, pk.tanggal_kegiatan, pk.lokasi_kegiatan, ' .
                'pk.id_pengaju, pk.status_pengajuan, pk.tahap_saat_ini, pk.id_organisasi, ' .
                'o.nama_organisasi, o.jenis_organisasi, o.id_induk AS hima_prodi_id, ' .
                'prodi.id_induk AS hima_fakultas_id, u.nama AS nama_pengaju'
            )
            ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = l.id_pengajuan', 'inner')
            ->join('organisasi o', 'o.id_organisasi = pk.id_organisasi', 'inner')
            ->join('organisasi prodi', 'prodi.id_organisasi = o.id_induk', 'left')
            ->join('pengguna u', 'u.id_pengguna = pk.id_pengaju', 'inner')
            ->where('l.id_lpj', $id)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    private function lpjDetailUrl(int $idPengajuan, ?string $decisionTimestamp = null): string
    {
        $db = \Config\Database::connect();
        $lpj = null;

        if ($decisionTimestamp !== null && $decisionTimestamp !== '') {
            $lpj = $db->table('lpj')
                ->where('id_pengajuan', $idPengajuan)
                ->where('status_verifikasi !=', 'Draft')
                ->where('tanggal_unggah <=', $decisionTimestamp)
                ->orderBy('tanggal_unggah', 'DESC')
                ->orderBy('versi_revisi', 'DESC')
                ->orderBy('id_lpj', 'DESC')
                ->get()
                ->getRowArray();
        }

        if (!$lpj) {
            $lpj = $db->table('lpj')
                ->where('id_pengajuan', $idPengajuan)
                ->where('status_verifikasi !=', 'Draft')
                ->orderBy('versi_revisi', 'DESC')
                ->orderBy('id_lpj', 'DESC')
                ->get()
                ->getRowArray();
        }

        return $lpj
            ? base_url('pemeriksa/lpj/' . (int) $lpj['id_lpj'])
            : base_url('pemeriksa/tugas');
    }

    /**
     * @return array{isRiwayatMode: bool, invalid: bool, decision: ?array, backUrl: string, backLabel: string}
     */
    private function resolveRiwayatContext(string $objek, ?int $idPengajuan, ?int $idPeminjaman): array
    {
        $from = strtolower(trim((string) $this->request->getGet('from')));
        if ($from !== 'riwayat') {
            return [
                'isRiwayatMode' => false,
                'invalid'       => false,
                'decision'      => null,
                'backUrl'       => base_url('pemeriksa/tugas') . $this->inboxContextQueryFromRequest(),
                'backLabel'     => 'Kembali ke Inbox',
            ];
        }

        $actorId     = (int) session()->get('id_pengguna');
        $keputusanId = (int) $this->request->getGet('keputusan');
        $builder     = \Config\Database::connect()
            ->table('keputusan k')
            ->select('k.*, p.nama AS nama_pemeriksa, r.nama_role AS role_pemeriksa')
            ->join('pengguna p', 'p.id_pengguna = k.id_pemeriksa', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('k.id_pemeriksa', $actorId)
            ->where('k.objek_pemeriksaan', $objek);

        if ($idPeminjaman !== null) {
            $builder->where('k.id_peminjaman', $idPeminjaman);
        } elseif ($idPengajuan !== null) {
            $builder->where('k.id_pengajuan', $idPengajuan);
        }

        if ($keputusanId > 0) {
            $builder->where('k.id_keputusan', $keputusanId);
        } else {
            $builder->orderBy('k.waktu_keputusan', 'DESC')
                ->orderBy('k.id_keputusan', 'DESC');
        }

        $decision = $builder->get()->getRowArray();
        if (!$decision) {
            return [
                'isRiwayatMode' => true,
                'invalid'       => true,
                'decision'      => null,
                'backUrl'       => base_url('pemeriksa/riwayat'),
                'backLabel'     => 'Kembali ke Riwayat',
            ];
        }

        return [
            'isRiwayatMode' => true,
            'invalid'       => false,
            'decision'      => $decision,
            'backUrl'       => base_url('pemeriksa/riwayat'),
            'backLabel'     => 'Kembali ke Riwayat',
        ];
    }

    /**
     * @return array{status: 'valid'|'not_uploaded'|'file_missing'|'corrupt_pdf', full_path: ?string, file_name: ?string, size_kb: ?float}
     */
    private function inspectUploadedPdf(?string $relativePath): array
    {
        $relativePath = trim((string) $relativePath);
        if ($relativePath === '') {
            return [
                'status'    => 'not_uploaded',
                'full_path' => null,
                'file_name' => null,
                'size_kb'   => null,
            ];
        }

        $uploadRoot = realpath(WRITEPATH . 'uploads');
        $fullPath   = realpath(WRITEPATH . ltrim($relativePath, '/\\'));
        $prefix     = $uploadRoot ? $uploadRoot . DIRECTORY_SEPARATOR : '';

        if (!$uploadRoot || !$fullPath || !is_file($fullPath)
            || strncasecmp($fullPath, $prefix, strlen($prefix)) !== 0
        ) {
            return [
                'status'    => 'file_missing',
                'full_path' => null,
                'file_name' => basename($relativePath),
                'size_kb'   => null,
            ];
        }

        $fileSize = (int) filesize($fullPath);
        $ext      = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $fh       = @fopen($fullPath, 'rb');
        $magic    = $fh ? fread($fh, 5) : '';
        if ($fh) {
            fclose($fh);
        }

        if ($ext !== 'pdf' || $fileSize <= 0 || $magic !== '%PDF-') {
            return [
                'status'    => 'corrupt_pdf',
                'full_path' => null,
                'file_name' => basename($fullPath),
                'size_kb'   => round($fileSize / 1024, 1),
            ];
        }

        return [
            'status'    => 'valid',
            'full_path' => $fullPath,
            'file_name' => basename($fullPath),
            'size_kb'   => round($fileSize / 1024, 1),
        ];
    }

    private function prodiOwnsProposal(array $proposal): bool
    {
        if ((int) session()->get('id_role') !== 2) {
            return true;
        }
        $db = \Config\Database::connect();
        $row = $db->table('pengguna pp')
            ->select('op.id_organisasi AS prodi_id')
            ->join('organisasi op', 'op.id_organisasi = pp.id_organisasi', 'inner')
            ->where('pp.id_pengguna', (int) session()->get('id_pengguna'))
            ->get()->getRowArray();
        if (!$row) {
            return false;
        }
        $db = \Config\Database::connect();
        $orgRow = $db->table('organisasi')
            ->select('id_induk')
            ->where('id_organisasi', (int) $proposal['id_organisasi'])
            ->get()->getRowArray();
        return (int) ($orgRow['id_induk'] ?? 0) === (int) $row['prodi_id'];
    }

    private function resolveLpjFacultyId(array $lpj): ?int
    {
        if (($lpj['jenis_organisasi'] ?? '') !== 'HIMA') {
            return null;
        }

        $facultyId = (int) ($lpj['hima_fakultas_id'] ?? 0);
        if ($facultyId > 0) {
            return $facultyId;
        }

        $db = \Config\Database::connect();
        $row = $db->table('organisasi hima')
            ->select('prodi.id_induk AS faculty_id', false)
            ->join('organisasi prodi', 'prodi.id_organisasi = hima.id_induk', 'inner')
            ->where('hima.id_organisasi', (int) ($lpj['id_organisasi'] ?? 0))
            ->get()
            ->getRowArray();

        return (int) ($row['faculty_id'] ?? 0) ?: null;
    }

    private function lpjBelongsToReviewer(array $lpj, int $roleId): bool
    {
        $organizationType = (string) ($lpj['jenis_organisasi'] ?? '');
        $expectedRole = PemeriksaWorkflow::lpjReviewerRole($organizationType);
        if ($expectedRole === null) {
            return false;
        }

        $actorId = (int) session()->get('id_pengguna');
        $actor = \Config\Database::connect()
            ->table('pengguna')
            ->select('id_organisasi')
            ->where('id_pengguna', $actorId)
            ->get()
            ->getRowArray();
        $actorOrgId = (int) ($actor['id_organisasi'] ?? 0);

        if ($roleId === 2 && $organizationType === 'HIMA') {
            return $actorOrgId > 0
                && $actorOrgId === (int) ($lpj['hima_prodi_id'] ?? $lpj['id_induk'] ?? 0)
                && ($lpj['status_verifikasi'] ?? '') === 'Belum Diperiksa';
        }

        if ($roleId === 3 && $organizationType === 'HIMA') {
            $facultyId = $this->resolveLpjFacultyId($lpj);
            return $actorOrgId > 0
                && $actorOrgId === $facultyId
                && in_array((string) ($lpj['status_verifikasi'] ?? ''), ['Belum Diperiksa', 'Diproses'], true)
                && in_array((string) ($lpj['tahap_saat_ini'] ?? ''), ['Fakultas/Akademik', 'Fakultas', 'Pemeriksa 2'], true);
        }

        if ($roleId === 3 && in_array($organizationType, ['UKM Fakultas', 'DEMA Fakultas'], true)) {
            if (($lpj['status_verifikasi'] ?? '') !== 'Belum Diperiksa') {
                return false;
            }

            $orgId = (int) ($lpj['hima_prodi_id'] ?? $lpj['id_induk'] ?? 0);
            if ($orgId > 0) {
                return $actorOrgId === $orgId;
            }

            $facultyName = trim((string) ($lpj['prodi_fakultas_induk'] ?? ''));
            if ($facultyName === '' || $actorOrgId <= 0) {
                return false;
            }
            $actorOrg = \Config\Database::connect()
                ->table('organisasi')
                ->select('nama_organisasi')
                ->where('id_organisasi', $actorOrgId)
                ->get()
                ->getRowArray();
            return strcasecmp((string) ($actorOrg['nama_organisasi'] ?? ''), $facultyName) === 0;
        }

        if ($roleId === 4 && in_array($organizationType, ['UKM Universitas', 'DEMA Universitas'], true)) {
            return ($lpj['status_verifikasi'] ?? '') === 'Belum Diperiksa';
        }

        return $expectedRole === $roleId;
    }

    private function isAssignedLpj(array $lpj): bool
    {
        $roleId = (int) session()->get('id_role');
        $status = (string) ($lpj['status_verifikasi'] ?? '');

        if (($lpj['jenis_organisasi'] ?? '') === 'HIMA') {
            if ($roleId === 2) {
                return $status === 'Belum Diperiksa' && $this->lpjBelongsToReviewer($lpj, 2);
            }
            if ($roleId === 3) {
                return in_array($status, ['Belum Diperiksa', 'Diproses'], true)
                    && $this->lpjBelongsToReviewer($lpj, 3);
            }
            return false;
        }

        return PemeriksaWorkflow::lpjReviewerRole((string) $lpj['jenis_organisasi']) === $roleId
            && $status === 'Belum Diperiksa';
    }

    private function canViewLpj(array $lpj): bool
    {
        $roleId = (int) session()->get('id_role');
        $organizationType = (string) ($lpj['jenis_organisasi'] ?? '');

        if ($organizationType === 'HIMA') {
            if ($roleId === 2) {
                return $this->lpjBelongsToReviewer($lpj, 2)
                    || $this->lpjBelongsToProdiHistory($lpj);
            }
            if ($roleId === 3) {
                return $this->lpjBelongsToReviewer($lpj, 3)
                    || $this->lpjBelongsToFacultyHistory($lpj);
            }
            return false;
        }

        if (PemeriksaWorkflow::lpjReviewerRole($organizationType) !== $roleId) {
            return false;
        }

        if ($roleId === 3 && in_array($organizationType, ['UKM Fakultas', 'DEMA Fakultas'], true)) {
            $actorId = (int) session()->get('id_pengguna');
            $actor = \Config\Database::connect()
                ->table('pengguna')
                ->select('id_organisasi')
                ->where('id_pengguna', $actorId)
                ->get()
                ->getRowArray();
            $actorOrgId = (int) ($actor['id_organisasi'] ?? 0);
            $facultyOrgId = (int) ($lpj['hima_prodi_id'] ?? $lpj['id_induk'] ?? 0);
            return $actorOrgId > 0 && $facultyOrgId > 0 && $actorOrgId === $facultyOrgId;
        }

        return true;
    }

    private function lpjBelongsToProdiHistory(array $lpj): bool
    {
        $actorId = (int) session()->get('id_pengguna');
        if ($actorId <= 0) {
            return false;
        }

        $actor = \Config\Database::connect()
            ->table('pengguna')
            ->select('id_organisasi')
            ->where('id_pengguna', $actorId)
            ->get()
            ->getRowArray();
        $actorOrgId = (int) ($actor['id_organisasi'] ?? 0);
        $prodiId = (int) ($lpj['hima_prodi_id'] ?? 0);
        if ($prodiId <= 0 || $actorOrgId !== $prodiId) {
            return false;
        }

        $decision = \Config\Database::connect()
            ->table('keputusan')
            ->where('id_pengajuan', (int) ($lpj['id_pengajuan'] ?? 0))
            ->where('objek_pemeriksaan', 'LPJ')
            ->where('id_pemeriksa', $actorId)
            ->get()
            ->getRowArray();

        return $decision !== null;
    }

    private function lpjBelongsToFacultyHistory(array $lpj): bool
    {
        $actorId = (int) session()->get('id_pengguna');
        if ($actorId <= 0) {
            return false;
        }

        $facultyId = $this->resolveLpjFacultyId($lpj);
        $actor = \Config\Database::connect()
            ->table('pengguna')
            ->select('id_organisasi')
            ->where('id_pengguna', $actorId)
            ->get()
            ->getRowArray();

        if ((int) ($actor['id_organisasi'] ?? 0) !== $facultyId) {
            return false;
        }

        return true;
    }

    private function isAssignedProposal(array $proposal): bool
    {
        return PemeriksaWorkflow::isAssignedProposal(
            (int) session()->get('id_role'),
            (string) $proposal['jenis_organisasi'],
            (string) $proposal['tahap_saat_ini'],
            (string) $proposal['status_pengajuan']
        );
    }

    private function canIssueProposalSk(array $proposal, ?array $existingSk): bool
    {
        $roleId = (int) session()->get('id_role');
        return $proposal['status_pengajuan'] === 'Disetujui'
            && PemeriksaWorkflow::proposalSkIssuerRole((string) $proposal['jenis_organisasi']) === $roleId
            && !$existingSk;
    }

    private function roomHasConflict(array $room): bool
    {
        $db = \Config\Database::connect();
        $scheduleConflict = $db->table('jadwal_ruangan')
            ->where('id_ruangan', (int) $room['id_ruangan'])
            ->where('tanggal', $room['tanggal_pinjam'])
            ->where('waktu_mulai <', $room['waktu_selesai'])
            ->where('waktu_selesai >', $room['waktu_mulai'])
            ->countAllResults();
        $bookingConflict = $db->table('peminjaman_ruangan')
            ->where('id_ruangan', (int) $room['id_ruangan'])
            ->where('tanggal_pinjam', $room['tanggal_pinjam'])
            ->whereIn('status_peminjaman', ['Diajukan', 'Diproses', 'Disetujui'])
            ->where('id_peminjaman !=', (int) $room['id_peminjaman'])
            ->where('waktu_mulai <', $room['waktu_selesai'])
            ->where('waktu_selesai >', $room['waktu_mulai'])
            ->countAllResults();

        return $scheduleConflict > 0 || $bookingConflict > 0;
    }

    private function decisionStatus(string $action): string
    {
        return match ($action) {
            'Setuju' => 'Disetujui',
            'Revisi' => 'Perlu Revisi',
            default  => 'Ditolak',
        };
    }

    private function notifyRole(int $roleId, string $message, ?int $idPengajuan = null, ?int $idOrganisasi = null): void
    {
        $db = \Config\Database::connect();
        $recipients = $db->table('pengguna')
            ->select('id_pengguna')
            ->where('id_role', $roleId)
            ->when($idOrganisasi !== null, static fn ($q) => $q->where('id_organisasi', $idOrganisasi))
            ->where('status_akun', 'Aktif')
            ->get()
            ->getResultArray();

        foreach ($recipients as $recipient) {
            $db->table('notifikasi')->insert([
                'id_penerima'   => (int) $recipient['id_pengguna'],
                'id_pengajuan'  => $idPengajuan,
                'id_peminjaman' => null,
                'pesan'         => $message,
                'kanal'         => 'Aplikasi',
                'status_baca'   => 'Belum Dibaca',
                'waktu'         => date('Y-m-d H:i:s'),
            ]);
        }
    }

    private function getProjectHistory(int $idPengajuan, ?string $stage = null): array
    {
        $builder = \Config\Database::connect()
            ->table('riwayat_status rs')
            ->select('rs.*, p.nama AS nama_pelaku, r.nama_role AS role_pelaku')
            ->join('pengguna p', 'p.id_pengguna = rs.id_pelaku', 'left')
            ->join('role r', 'r.id_role = p.id_role', 'left')
            ->where('rs.id_pengajuan', $idPengajuan);
        if ($stage !== null) {
            if ($stage === 'Pengajuan Dana') {
                $builder->whereIn('rs.tahap_proses', ['Pengajuan Dana', 'Dana']);
            } else {
                $builder->where('rs.tahap_proses', $stage);
            }
        }

        return $builder
            ->orderBy('rs.waktu', 'DESC')
            ->orderBy('rs.id_riwayat', 'DESC')
            ->get()
            ->getResultArray();
    }

    private function getDecisionSummary(): array
    {
        $roleId  = (int) session()->get('id_role');
        $actorId = (int) session()->get('id_pengguna');
        $allowedObjects = match ($roleId) {
            2 => ['Proposal', 'LPJ'],
            3 => ['Proposal', 'Peminjaman Ruangan', 'LPJ'],
            4 => ['Proposal', 'LPJ'],
            default => [],
        };

        $builder = \Config\Database::connect()
            ->table('keputusan k')
            ->select('k.keputusan, COUNT(*) AS total')
            ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = k.id_pengajuan', 'left')
            ->join('organisasi op', 'op.id_organisasi = pk.id_organisasi', 'left')
            ->where('k.id_pemeriksa', $actorId);

        if ($allowedObjects !== []) {
            $builder->whereIn('k.objek_pemeriksaan', $allowedObjects);
        }
        if ($roleId === 2) {
            $builder->where('op.jenis_organisasi', 'HIMA');
        }

        $rows = $builder->groupBy('k.keputusan')
            ->get()
            ->getResultArray();

        $summary = [];
        foreach ($rows as $row) {
            $summary[$row['keputusan']] = (int) $row['total'];
        }

        return $summary;
    }

    private function proposalTypesForRole(int $roleId): array
    {
        return match ($roleId) {
            2 => ['HIMA'],
            3 => ['HIMA', 'UKM Fakultas', 'DEMA Fakultas'],
            4 => ['UKM Universitas', 'DEMA Universitas'],
            default => [],
        };
    }

    private function fundDetailUrl(int $idPengajuan): string
    {
        $fund = \Config\Database::connect()
            ->table('pengajuan_dana')
            ->select('id_dana')
            ->where('id_pengajuan', $idPengajuan)
            ->orderBy('id_dana', 'DESC')
            ->get()
            ->getRowArray();

        return $fund
            ? base_url('pemeriksa/dana/' . (int) $fund['id_dana'])
            : base_url('pemeriksa/tugas');
    }
}
