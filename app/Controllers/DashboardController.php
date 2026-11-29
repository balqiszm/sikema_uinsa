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
                'total'       => 0,
                'disetujui'   => 0,
                'dalam_proses'=> 0,
                'perlu_revisi'=> 0,
                'draft'       => 0,
            ];

            $recentItems = [];
            $subtitle    = 'Selamat datang di SI-KEMA UINSA. Pilih layanan yang ingin kamu ajukan.';

            if ($pengaju && !empty($pengaju['id_organisasi'])) {
                $idOrg = (int) $pengaju['id_organisasi'];

                $kegiatanRows = $db->table('pengajuan_kegiatan')
                    ->where('id_organisasi', $idOrg)
                    ->orderBy('created_at', 'DESC')
                    ->orderBy('id_pengajuan', 'DESC')
                    ->get()
                    ->getResultArray();

                $stats['total'] = count($kegiatanRows);
                foreach ($kegiatanRows as $row) {
                    $st = $row['status_pengajuan'];
                    if ($st === 'Draft') {
                        $stats['draft']++;
                    } elseif (in_array($st, ['Diajukan', 'Diproses'], true)) {
                        $stats['dalam_proses']++;
                    } elseif ($st === 'Perlu Revisi') {
                        $stats['perlu_revisi']++;
                    } elseif (in_array($st, ['Disetujui', 'Selesai'], true)) {
                        $stats['disetujui']++;
                    }
                }

                // Gabungkan pengajuan terbaru: Proposal, Peminjaman Ruangan, dan LPJ
                foreach (array_slice($kegiatanRows, 0, 5) as $k) {
                    $pemeriksa = $k['tahap_saat_ini'] ?: '-';
                    if ($k['status_pengajuan'] === 'Draft') {
                        $pemeriksa = '-';
                    }
                    $recentItems[] = [
                        'sort_date' => $k['waktu_submit'] ?? $k['created_at'],
                        'kegiatan'  => $k['nama_kegiatan'],
                        'layanan'   => 'Proposal',
                        'pemeriksa' => $pemeriksa,
                        'status'    => $k['status_pengajuan'],
                        'url'       => $k['status_pengajuan'] === 'Draft'
                            ? base_url('pengaju/kegiatan/edit/' . $k['id_pengajuan'])
                            : base_url('pengaju/kegiatan/detail/' . $k['id_pengajuan']),
                    ];
                }

                $pinjamanRows = $db->table('peminjaman_ruangan pr')
                    ->select('pr.*, r.nama_ruangan')
                    ->join('ruangan r', 'r.id_ruangan = pr.id_ruangan', 'left')
                    ->join('pengguna p', 'p.id_pengguna = pr.id_pengaju', 'inner')
                    ->where('p.id_organisasi', $idOrg)
                    ->orderBy('pr.id_peminjaman', 'DESC')
                    ->limit(3)
                    ->get()
                    ->getResultArray();

                foreach ($pinjamanRows as $p) {
                    $recentItems[] = [
                        'sort_date' => $p['tanggal_pinjam'] . ' 00:00:00',
                        'kegiatan'  => $p['nama_ruangan'] ?: $p['keperluan'],
                        'layanan'   => 'Ruangan',
                        'pemeriksa' => 'Fakultas',
                        'status'    => $p['status_peminjaman'],
                        'url'       => base_url('pengaju/peminjaman/detail/' . $p['id_peminjaman']),
                    ];
                }

                $lpjRows = $db->table('lpj l')
                    ->select('l.*, pk.nama_kegiatan')
                    ->join('pengajuan_kegiatan pk', 'pk.id_pengajuan = l.id_pengajuan', 'inner')
                    ->where('pk.id_organisasi', $idOrg)
                    ->orderBy('l.tanggal_unggah', 'DESC')
                    ->limit(3)
                    ->get()
                    ->getResultArray();

                $lpjVerifLabel = match ($pengaju['jenis_organisasi'] ?? '') {
                    'HIMA' => 'Prodi',
                    'UKM Fakultas', 'DEMA Fakultas' => 'Fakultas',
                    default => 'Wakil Rektor',
                };

                foreach ($lpjRows as $l) {
                    $recentItems[] = [
                        'sort_date' => $l['tanggal_unggah'],
                        'kegiatan'  => $l['nama_kegiatan'],
                        'layanan'   => 'LPJ',
                        'pemeriksa' => $lpjVerifLabel,
                        'status'    => $l['status_verifikasi'] === 'Belum Diperiksa' ? 'Diproses' : $l['status_verifikasi'],
                        'url'       => base_url('pengaju/lpj/unggah/' . $l['id_pengajuan']),
                    ];
                }

                usort($recentItems, static fn ($a, $b) => strcmp((string) $b['sort_date'], (string) $a['sort_date']));
                $recentItems = array_slice($recentItems, 0, 5);

                if ($stats['perlu_revisi'] > 0) {
                    $subtitle = 'Ada ' . $stats['perlu_revisi'] . ' pengajuan yang perlu direvisi. Periksa catatan pemeriksa segera.';
                } elseif ($stats['draft'] > 0 && $stats['dalam_proses'] === 0) {
                    $subtitle = 'Kamu punya ' . $stats['draft'] . ' draft yang belum dikirim. Lanjutkan dari daftar Pengajuan Terbaru.';
                } elseif ($stats['dalam_proses'] > 0) {
                    $subtitle = 'Pengajuanmu sedang diproses. Pantau statusnya di Pengajuan Terbaru.';
                } elseif ($stats['disetujui'] > 0) {
                    $subtitle = 'Pengajuanmu telah disetujui. Pantau SK, Dana, Pelaksanaan, dan LPJ.';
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
