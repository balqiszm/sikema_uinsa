<?php

namespace App\Controllers\Pengaju;

use App\Controllers\BaseController;
use App\Libraries\PemeriksaWorkflow;
use App\Models\NotifikasiModel;
use App\Models\RiwayatStatusModel;
use CodeIgniter\HTTP\Files\UploadedFile;

abstract class BasePengajuController extends BaseController
{
    /**
     * Ambil data pengguna login beserta organisasinya langsung dari database.
     */
    protected function getCurrentPengaju(): ?array
    {
        $idPengguna = (int) session()->get('id_pengguna');
        if ($idPengguna <= 0) {
            return null;
        }

        $db = \Config\Database::connect();

        return $db->table('pengguna')
            ->select('
                pengguna.id_pengguna,
                pengguna.id_role,
                pengguna.id_organisasi,
                pengguna.nama,
                organisasi.nama_organisasi,
                organisasi.jenis_organisasi,
                organisasi.prodi_fakultas_induk
            ')
            ->join('organisasi', 'organisasi.id_organisasi = pengguna.id_organisasi', 'left')
            ->where('pengguna.id_pengguna', $idPengguna)
            ->get()
            ->getRowArray();
    }

    protected function roomBookingValidationError(
        int $idRuangan,
        string $tanggal,
        string $waktuMulai,
        string $waktuSelesai,
        int $jumlahPeserta,
        ?int $excludePeminjaman = null
    ): ?string {
        $mulai = \DateTimeImmutable::createFromFormat('!H:i', $waktuMulai);
        $selesai = \DateTimeImmutable::createFromFormat('!H:i', $waktuSelesai);
        if (!$mulai || !$selesai || $mulai->format('H:i') !== $waktuMulai
            || $selesai->format('H:i') !== $waktuSelesai || $selesai <= $mulai
        ) {
            return 'Jam mulai dan selesai tidak valid.';
        }

        $db = \Config\Database::connect();
        $ruangan = $db->table('ruangan')
            ->select('kapasitas')
            ->where('id_ruangan', $idRuangan)
            ->where('status_aktif', 'Aktif')
            ->get()
            ->getRowArray();

        if (!$ruangan) {
            return 'Ruangan tidak tersedia atau sudah tidak aktif.';
        }
        if ($jumlahPeserta <= 0 || $jumlahPeserta > (int) $ruangan['kapasitas']) {
            return 'Jumlah peserta harus lebih dari 0 dan tidak melebihi kapasitas ruangan.';
        }

        $scheduleConflict = $db->table('jadwal_ruangan')
            ->where('id_ruangan', $idRuangan)
            ->where('tanggal', $tanggal)
            ->where('waktu_mulai <', $waktuSelesai)
            ->where('waktu_selesai >', $waktuMulai)
            ->countAllResults();
        $bookingQuery = $db->table('peminjaman_ruangan')
            ->where('id_ruangan', $idRuangan)
            ->where('tanggal_pinjam', $tanggal)
            ->whereIn('status_peminjaman', ['Diajukan', 'Diproses', 'Disetujui'])
            ->where('waktu_mulai <', $waktuSelesai)
            ->where('waktu_selesai >', $waktuMulai);
        if ($excludePeminjaman !== null) {
            $bookingQuery->where('id_peminjaman !=', $excludePeminjaman);
        }

        if ($scheduleConflict > 0 || $bookingQuery->countAllResults() > 0) {
            return 'Jadwal yang dipilih bentrok dengan penggunaan ruangan lain. Silakan pilih waktu atau ruangan lain.';
        }

        return null;
    }

    /**
     * Tentukan jalur pemeriksa otomatis berdasarkan jenis_organisasi (BR-01, BR-02, BR-03).
     *
     * @return list<array{tahap: string, peran: string, keterangan: string, id_role: int}>
     */
    protected function getJalurPemeriksa(?array $pengaju): array
    {
        if (!$pengaju || empty($pengaju['jenis_organisasi'])) {
            return [];
        }

        $db    = \Config\Database::connect();
        $roles = $db->table('role')->get()->getResultArray();
        $byId  = [];
        foreach ($roles as $role) {
            $byId[(int) $role['id_role']] = $role;
        }

        $jenis = $pengaju['jenis_organisasi'];
        $induk = $pengaju['prodi_fakultas_induk'] ?: 'Unit terkait';
        $jalur = [];

        if ($jenis === 'HIMA') {
            if (isset($byId[2])) {
                $jalur[] = [
                    'id_role'    => 2,
                    'tahap'      => 'Pemeriksa 1',
                    'peran'      => $byId[2]['nama_role'],
                    'keterangan' => $byId[2]['deskripsi'] . ' (' . $induk . ')',
                ];
            }
            if (isset($byId[3])) {
                $jalur[] = [
                    'id_role'    => 3,
                    'tahap'      => 'Pemeriksa 2',
                    'peran'      => $byId[3]['nama_role'],
                    'keterangan' => $byId[3]['deskripsi'],
                ];
            }
        } elseif ($jenis === 'UKM Fakultas' || $jenis === 'DEMA Fakultas') {
            if (isset($byId[3])) {
                $jalur[] = [
                    'id_role'    => 3,
                    'tahap'      => 'Pemeriksa 1',
                    'peran'      => $byId[3]['nama_role'],
                    'keterangan' => $byId[3]['deskripsi'] . ' (' . $induk . ')',
                ];
            }
        } elseif ($jenis === 'UKM Universitas' || $jenis === 'DEMA Universitas') {
            if (isset($byId[4])) {
                $jalur[] = [
                    'id_role'    => 4,
                    'tahap'      => 'Pemeriksa 1',
                    'peran'      => $byId[4]['nama_role'],
                    'keterangan' => $byId[4]['deskripsi'] . ' (' . $induk . ')',
                ];
            }
        }

        return $jalur;
    }

    /**
     * Dapatkan role pemeriksa pertama dan label tahap awal proposal.
     *
     * @return array{role_id: int, tahap: string, label: string}
     */
    protected function getInitialProposalExaminer(?array $pengaju): array
    {
        $jenis = $pengaju['jenis_organisasi'] ?? '';
        if ($jenis === 'HIMA') {
            return ['role_id' => 2, 'tahap' => 'Prodi', 'label' => 'Prodi', 'id_organisasi' => $this->resolveHimaProdiId($pengaju)];
        }
        if ($jenis === 'UKM Fakultas' || $jenis === 'DEMA Fakultas') {
            return ['role_id' => 3, 'tahap' => 'Fakultas/Akademik', 'label' => 'Fakultas/Akademik'];
        }
        return ['role_id' => 4, 'tahap' => 'Wakil Rektor', 'label' => 'Wakil Rektor'];
    }

    /**
     * Dapatkan role verifikator LPJ (BR-11).
     *
     * @return array{role_id: int, label: string}
     */
    protected function getLpjExaminer(?array $pengaju): array
    {
        $jenis = $pengaju['jenis_organisasi'] ?? '';
        $roleId = PemeriksaWorkflow::lpjReviewerRole($jenis) ?? 4;
        $idOrganisasi = null;

        if ($jenis === 'HIMA') {
            $idOrganisasi = $this->resolveHimaProdiId($pengaju);
        }

        return [
            'role_id' => $roleId,
            'label'   => PemeriksaWorkflow::stageForRole($roleId) ?? 'Wakil Rektor',
            'id_organisasi' => $idOrganisasi,
        ];
    }

    /**
     * Kirim notifikasi dalam aplikasi ke semua akun aktif dengan role tertentu.
     */
    protected function resolveHimaProdiId(?array $pengaju): ?int
    {
        if (($pengaju['jenis_organisasi'] ?? '') !== 'HIMA') return null;
        $db = \Config\Database::connect();
        $row = $db->table('organisasi hima')
            ->select('hima.id_induk AS prodi_id')
            ->where('hima.id_organisasi', (int) ($pengaju['id_organisasi'] ?? 0))
            ->where('hima.jenis_organisasi', 'HIMA')
            ->get()->getRowArray();
        return (int) ($row['prodi_id'] ?? 0) ?: null;
    }

    protected function notifyRole(int $roleId, string $pesan, ?int $idPengajuan = null, ?int $idPeminjaman = null, ?int $idOrganisasi = null): void
    {
        $db         = \Config\Database::connect();
        $recipients = $db->table('pengguna')
            ->select('id_pengguna')
            ->where('id_role', $roleId)
            ->when($idOrganisasi !== null, static fn ($q) => $q->where('id_organisasi', $idOrganisasi))
            ->where('status_akun', 'Aktif')
            ->get()
            ->getResultArray();

        $notifModel = new NotifikasiModel();
        $now        = date('Y-m-d H:i:s');

        foreach ($recipients as $row) {
            $notifModel->insert([
                'id_penerima'   => (int) $row['id_pengguna'],
                'id_pengajuan'  => $idPengajuan,
                'id_peminjaman' => $idPeminjaman,
                'pesan'         => $pesan,
                'kanal'         => 'Aplikasi',
                'status_baca'   => 'Belum Dibaca',
                'waktu'         => $now,
            ]);
        }
    }

    /**
     * Catat riwayat status (BR-13).
     */
    protected function recordRiwayat(
        int $idPelaku,
        string $tahapProses,
        string $status,
        string $aksi,
        ?int $idPengajuan = null,
        ?int $idPeminjaman = null
    ): void {
        $riwayatModel = new RiwayatStatusModel();
        $riwayatModel->insert([
            'id_pengajuan'  => $idPengajuan,
            'id_peminjaman' => $idPeminjaman,
            'id_pelaku'     => $idPelaku,
            'tahap_proses'  => $tahapProses,
            'status'        => $status,
            'aksi'          => $aksi,
            'waktu'         => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Validasi dan simpan file PDF ke writable/uploads/{subDir}.
     *
     * @return array{ok: bool, error?: string, path?: string, original_name?: string, size_kb?: float}
     */
    protected function storeUploadedPdf(?UploadedFile $file, string $subDir, int $maxMb = 10): array
    {
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'Tidak ada file yang dipilih.'];
        }

        if (!$file->isValid()) {
            return ['ok' => false, 'error' => 'Gagal mengunggah file: ' . $file->getErrorString()];
        }

        $ext  = strtolower($file->getClientExtension());
        $mime = strtolower((string) $file->getMimeType());
        if ($ext !== 'pdf' || !in_array($mime, ['application/pdf', 'application/x-pdf', 'application/octet-stream'], true)) {
            return ['ok' => false, 'error' => 'Berkas "' . $file->getClientName() . '" harus berformat PDF.'];
        }

        $maxBytes = $maxMb * 1024 * 1024;
        if ($file->getSize() > $maxBytes) {
            return ['ok' => false, 'error' => 'Ukuran berkas "' . $file->getClientName() . '" maksimal ' . $maxMb . ' MB.'];
        }

        $targetDir = WRITEPATH . 'uploads/' . trim($subDir, '/');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        return [
            'ok'            => true,
            'path'          => 'uploads/' . trim($subDir, '/') . '/' . $newName,
            'original_name' => $file->getClientName(),
            'size_kb'       => round($file->getSizeByUnit('kb'), 2),
        ];
    }

    /**
     * Validasi dan simpan lampiran LPJ (PDF atau gambar JPG/PNG untuk dokumentasi/nota).
     *
     * @return array{ok: bool, error?: string, path?: string, original_name?: string, size_kb?: float}
     */
    protected function storeUploadedLpjAttachment(?UploadedFile $file, string $subDir = 'lpj_pendukung', int $maxMb = 10): array
    {
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'Tidak ada file yang dipilih.'];
        }

        if (!$file->isValid()) {
            return ['ok' => false, 'error' => 'Gagal mengunggah file: ' . $file->getErrorString()];
        }

        $ext  = strtolower($file->getClientExtension());
        $mime = strtolower((string) $file->getMimeType());
        $allowedExt  = ['pdf', 'jpg', 'jpeg', 'png'];
        $allowedMime = [
            'application/pdf',
            'application/x-pdf',
            'application/octet-stream',
            'image/jpeg',
            'image/jpg',
            'image/png',
        ];
        if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
            return ['ok' => false, 'error' => 'Lampiran "' . $file->getClientName() . '" harus berformat PDF, JPG, atau PNG.'];
        }

        $maxBytes = $maxMb * 1024 * 1024;
        if ($file->getSize() > $maxBytes) {
            return ['ok' => false, 'error' => 'Ukuran berkas "' . $file->getClientName() . '" maksimal ' . $maxMb . ' MB.'];
        }

        $targetDir = WRITEPATH . 'uploads/' . trim($subDir, '/');
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        return [
            'ok'            => true,
            'path'          => 'uploads/' . trim($subDir, '/') . '/' . $newName,
            'original_name' => $file->getClientName(),
            'size_kb'       => round($file->getSizeByUnit('kb'), 2),
        ];
    }
}
