<?php

namespace App\Controllers;

class DashboardController extends BaseController
{
    public function index()
    {
        $roleId = (int) session()->get('id_role');

        if (in_array($roleId, [2, 3, 4], true)) {
            return redirect()->to(base_url('pemeriksa'));
        }

        if ($roleId === 1) {
            $db         = \Config\Database::connect();
            $idPengguna = (int) session()->get('id_pengguna');
            $pengaju    = $db->table('pengguna')
                ->select('pengguna.*, organisasi.nama_organisasi, organisasi.jenis_organisasi')
                ->join('organisasi', 'organisasi.id_organisasi = pengguna.id_organisasi', 'left')
                ->where('pengguna.id_pengguna', $idPengguna)
                ->get()
                ->getRowArray();

            $stats = [
                'proposal'       => 0,
                'ruangan'        => 0,
                'draft'          => 0,
                'dalam_proses'   => 0,
                'perlu_revisi'   => 0,
                'disetujui'      => 0,
                'ditolak'        => 0,
                'lpj_diproses'   => 0,
                'lpj_revisi'     => 0,
            ];
            $recentItems = [];
            $subtitle = 'Selamat datang di SI-KEMA UINSA. Pilih layanan yang ingin kamu ajukan.';

            if ($pengaju && !empty($pengaju['id_organisasi'])) {
                $idOrg = (int) $pengaju['id_organisasi'];
                $kegiatanRows = $db->table('pengajuan_kegiatan')
                    ->where('id_organisasi', $idOrg)
                    ->orderBy('created_at', 'DESC')
                    ->orderBy('id_pengajuan', 'DESC')
                    ->get()
                    ->getResultArray();

                $roomRows = $db->table('peminjaman_ruangan pr')
                    ->select(
                        'pr.*, pk.nama_kegiatan, ' .
                        '(SELECT MAX(rs.waktu) FROM riwayat_status rs WHERE rs.id_peminjaman = pr.id_peminjaman) AS activity_at',
                        false
                    )
                    ->join('pengguna p', 'p.id_pengguna = pr.id_pengaju', 'inner')
                    ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = pr.id_pengajuan', 'left')
                    ->where('p.id_organisasi', $idOrg)
                    ->orderBy('pr.id_peminjaman', 'DESC')
                    ->get()
                    ->getResultArray();

                $lpjRows = $db->table('lpj l')
                    ->select('l.*, pk.nama_kegiatan, pk.status_pengajuan, pk.tahap_saat_ini')
                    ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = l.id_pengajuan', 'inner')
                    ->where('pk.id_organisasi', $idOrg)
                    ->whereIn('pk.status_pengajuan', ['Disetujui', 'Selesai'])
                    ->where('l.id_lpj = (SELECT l2.id_lpj FROM lpj l2 WHERE l2.id_pengajuan = l.id_pengajuan ORDER BY l2.versi_revisi DESC, l2.id_lpj DESC LIMIT 1)', null, false)
                    ->orderBy('l.tanggal_unggah', 'DESC')
                    ->get()
                    ->getResultArray();

                $stats['proposal'] = count($kegiatanRows);
                $stats['ruangan'] = count($roomRows);

                foreach ($kegiatanRows as $k) {
                    $status = $k['status_pengajuan'];
                    if ($status === 'Draft') {
                        $stats['draft']++;
                    } elseif (in_array($status, ['Diajukan', 'Diproses'], true)) {
                        $stats['dalam_proses']++;
                    } elseif ($status === 'Perlu Revisi') {
                        $stats['perlu_revisi']++;
                    } elseif (in_array($status, ['Disetujui', 'Selesai'], true)) {
                        $stats['disetujui']++;
                    } elseif ($status === 'Ditolak') {
                        $stats['ditolak']++;
                    }

                    $draftUrl = match ($k['tahap_saat_ini']) {
                        'Langkah 2: Dokumen' => base_url('pengaju/kegiatan/dokumen/' . (int) $k['id_pengajuan']),
                        'Langkah 3: Ruangan' => base_url('pengaju/kegiatan/ruangan/' . (int) $k['id_pengajuan']),
                        'Langkah 4: Review & Submit' => base_url('pengaju/kegiatan/review/' . (int) $k['id_pengajuan']),
                        default => base_url('pengaju/kegiatan/edit/' . (int) $k['id_pengajuan']),
                    };
                    $recentItems[] = [
                        'sort_date' => $k['waktu_submit'] ?: $k['created_at'],
                        'kegiatan'  => $k['nama_kegiatan'],
                        'layanan'   => 'Proposal',
                        'pemeriksa' => in_array($status, ['Diajukan', 'Diproses', 'Perlu Revisi'], true)
                            ? ($k['tahap_saat_ini'] ?: '-')
                            : '-',
                        'status'    => $status,
                        'url'       => $status === 'Draft'
                            ? $draftUrl
                            : ($status === 'Perlu Revisi'
                                ? base_url('pengaju/kegiatan/revisi/' . (int) $k['id_pengajuan'])
                                : base_url('pengaju/kegiatan/detail/' . (int) $k['id_pengajuan'])),
                    ];
                }

                foreach ($roomRows as $room) {
                    $status = $room['status_peminjaman'];
                    if (in_array($status, ['Diajukan', 'Diproses'], true)) {
                        $stats['dalam_proses']++;
                    } elseif ($status === 'Perlu Revisi') {
                        $stats['perlu_revisi']++;
                    } elseif ($status === 'Disetujui') {
                        $stats['disetujui']++;
                    } elseif (in_array($status, ['Ditolak', 'Dibatalkan'], true)) {
                        $stats['ditolak']++;
                    }

                    $roomId = (int) $room['id_peminjaman'];
                    $recentItems[] = [
                        'sort_date' => $room['activity_at'] ?: $room['tanggal_pinjam'],
                        'kegiatan'  => $room['nama_kegiatan'] ?: $room['keperluan'],
                        'layanan'   => 'Ruangan',
                        'pemeriksa' => in_array($status, ['Diajukan', 'Diproses', 'Perlu Revisi'], true)
                            ? 'Fakultas/Akademik'
                            : '-',
                        'status'    => $status,
                        'url'       => $status === 'Perlu Revisi'
                            ? base_url('pengaju/peminjaman/revisi/' . $roomId)
                            : base_url('pengaju/peminjaman/detail/' . $roomId),
                    ];
                }

                foreach ($lpjRows as $lpj) {
                    if (in_array($lpj['status_verifikasi'], ['Belum Diperiksa', 'Diproses'], true)) {
                        $stats['lpj_diproses']++;
                    } elseif ($lpj['status_verifikasi'] === 'Perlu Revisi') {
                        $stats['lpj_revisi']++;
                    }
                    $lpjReviewer = match ($pengaju['jenis_organisasi'] ?? '') {
                        'HIMA' => (
                            $lpj['status_verifikasi'] === 'Diproses'
                            || in_array($lpj['tahap_saat_ini'] ?? '', ['Fakultas/Akademik', 'Fakultas', 'Pemeriksa 2'], true)
                        ) ? 'Fakultas/Akademik' : 'Prodi',
                        'UKM Fakultas', 'DEMA Fakultas' => 'Fakultas/Akademik',
                        default => 'Wakil Rektor',
                    };
                    $isApproved = $lpj['status_verifikasi'] === 'Disetujui';
                    $recentItems[] = [
                        'sort_date' => $lpj['tanggal_unggah'],
                        'kegiatan'  => $lpj['nama_kegiatan'],
                        'layanan'   => 'LPJ',
                        'pemeriksa' => $isApproved ? '-' : $lpjReviewer,
                        'status'    => $lpj['status_verifikasi'] === 'Belum Diperiksa'
                            ? 'Diproses'
                            : $lpj['status_verifikasi'],
                        'url'       => $isApproved
                            ? base_url('pengaju/lpj/selesai/' . (int) $lpj['id_pengajuan'])
                            : base_url('pengaju/lpj/unggah/' . (int) $lpj['id_pengajuan']),
                    ];
                }

                usort($recentItems, static fn (array $a, array $b): int => strcmp((string) $b['sort_date'], (string) $a['sort_date']));
                $recentItems = array_slice($recentItems, 0, 5);

                $needsRevision = $stats['perlu_revisi'] + $stats['lpj_revisi'];
                $waiting = $stats['dalam_proses'] + $stats['lpj_diproses'];
                if ($needsRevision > 0) {
                    $subtitle = 'Ada ' . $needsRevision . ' pengajuan atau LPJ yang perlu direvisi. Periksa catatan pemeriksa.';
                } elseif ($stats['draft'] > 0) {
                    $subtitle = 'Kamu punya ' . $stats['draft'] . ' draft proposal yang dapat dilanjutkan dari Pengajuan Saya.';
                } elseif ($waiting > 0) {
                    $subtitle = 'Ada ' . $waiting . ' pengajuan atau LPJ yang sedang menunggu pemeriksa.';
                } elseif ($stats['disetujui'] > 0) {
                    $subtitle = 'Pengajuan disetujui. Pantau dokumen resmi, dana, pelaksanaan, dan LPJ.';
                }
            }

            return view('pengaju/dashboard', [
                'pengaju'     => $pengaju,
                'stats'       => $stats,
                'recentItems' => $recentItems,
                'subtitle'    => $subtitle,
            ]);
        }

        $db = \Config\Database::connect();

        return view('dashboard/index', [
            'stats' => [
                'active_users' => $db->table('pengguna')
                    ->where('status_akun', 'Aktif')
                    ->countAllResults(),
                'inactive_users' => $db->table('pengguna')
                    ->where('status_akun !=', 'Aktif')
                    ->countAllResults(),
                'active_organizations' => $db->table('organisasi')
                    ->where('status_aktif', 'Aktif')
                    ->countAllResults(),
                'active_rooms' => $db->table('ruangan')
                    ->where('status_aktif', 'Aktif')
                    ->countAllResults(),
            ],
        ]);
    }
}
