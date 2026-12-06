<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\PemeriksaWorkflow;

class TambahOrganisasiController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        $data['organisasi'] = $db->table('organisasi')
            ->orderBy('nama_organisasi', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/peran_unit/tambah', $data);
    }

    public function simpan()
    {
        $validOrgTypes = implode(',', PemeriksaWorkflow::VALID_ORG_TYPES);
        $rules = [
            'nama_organisasi' => 'required',
            'jenis_organisasi' => 'required|in_list[' . $validOrgTypes . ']',
            'status_aktif' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $db = \Config\Database::connect();

        $db->table('organisasi')->insert([
            'id_induk' => $this->request->getPost('id_induk') ?: null,
            'nama_organisasi' => $this->request->getPost('nama_organisasi'),
            'jenis_organisasi' => $this->request->getPost('jenis_organisasi'),
            'prodi_fakultas_induk' => $this->request->getPost('prodi_fakultas_induk'),
            'status_aktif' => $this->request->getPost('status_aktif'),
        ]);

        return redirect()->to(base_url('admin/peran-unit'))
            ->with('success', 'Unit organisasi berhasil ditambahkan.');
    }


    public function edit($id)
    {
        $db = \Config\Database::connect();

        $data['akunOrganisasi'] = $db->table('organisasi')
            ->where('id_organisasi', $id)
            ->get()
            ->getRowArray();

        if (!$data['akunOrganisasi']) {
            return redirect()->to(base_url('admin/peran-unit'))
                ->with('error', 'Unit organisasi tidak ditemukan.');
        }

        $data['organisasi'] = $db->table('organisasi')
            ->where('id_organisasi !=', $id)
            ->orderBy('nama_organisasi', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/peran_unit/edit_organisasi', $data);
    }

    public function update($id)
    {
        $db = \Config\Database::connect();

        $organisasi = $db->table('organisasi')
            ->where('id_organisasi', $id)
            ->get()
            ->getRowArray();

        if (!$organisasi) {
            return redirect()->to(base_url('admin/peran-unit'))
                ->with('error', 'Unit organisasi tidak ditemukan.');
        }

        $validOrgTypes = implode(',', PemeriksaWorkflow::VALID_ORG_TYPES);
        $rules = [
            'nama_organisasi' => 'required',
            'jenis_organisasi' => 'required|in_list[' . $validOrgTypes . ']',
            'status_aktif' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $idInduk = $this->request->getPost('id_induk') ?: null;

        if ($idInduk !== null) {
            $parent = $db->table('organisasi')->where('id_organisasi', $idInduk)->get()->getRowArray();
            if (!$parent || $this->createsCycle($db, (int) $id, (int) $idInduk)) {
                return redirect()->back()->withInput()->with('error', 'Organisasi induk tidak valid atau membentuk siklus hierarki.');
            }
        }

        // Organisasi tidak boleh menjadi induk dirinya sendiri
        if ($idInduk == $id) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Organisasi tidak boleh menjadi induk dirinya sendiri.');
        }

        $db->table('organisasi')
            ->where('id_organisasi', $id)
            ->update([
                'id_induk' => $idInduk,
                'nama_organisasi' => $this->request->getPost('nama_organisasi'),
                'jenis_organisasi' => $this->request->getPost('jenis_organisasi'),
                'prodi_fakultas_induk' => $this->request->getPost('prodi_fakultas_induk'),
                'status_aktif' => $this->request->getPost('status_aktif'),
            ]);

        return redirect()->to(base_url('admin/peran-unit'))
            ->with('success', 'Unit organisasi berhasil diperbarui.');
    }

    public function hapus($id)
    {
        $db = \Config\Database::connect();

        $organisasi = $db->table('organisasi')
            ->where('id_organisasi', $id)
            ->get()
            ->getRowArray();

        if (!$organisasi) {
            return redirect()->to(base_url('admin/peran-unit'))
                ->with('error', 'Unit organisasi tidak ditemukan.');
        }

        // Cek apakah organisasi masih menjadi induk unit lain
        $jumlahAnak = $db->table('organisasi')
            ->where('id_induk', $id)
            ->countAllResults();

        // Cek apakah organisasi masih digunakan oleh akun
        $jumlahPengguna = $db->table('pengguna')
            ->where('id_organisasi', $id)
            ->countAllResults();

        if ($jumlahAnak > 0 || $jumlahPengguna > 0) {
            return redirect()->to(base_url('admin/peran-unit'))
                ->with(
                    'error',
                    'Unit organisasi tidak dapat dihapus karena masih memiliki unit turunan atau digunakan oleh akun pengguna.'
                );
        }

        $db->table('organisasi')
            ->where('id_organisasi', $id)
            ->delete();

        return redirect()->to(base_url('admin/peran-unit'))
            ->with('success', 'Unit organisasi berhasil dihapus.');
    }

    private function createsCycle($db, int $childId, int $parentId): bool
    {
        $seen = [];
        $current = $parentId;
        while ($current > 0) {
            if ($current === $childId || isset($seen[$current])) return true;
            $seen[$current] = true;
            $row = $db->table('organisasi')->select('id_induk')->where('id_organisasi', $current)->get()->getRowArray();
            $current = (int) ($row['id_induk'] ?? 0);
        }
        return false;
    }
}
    