<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class TambahRuanganController extends BaseController
{
    public function index()
    {
        return view('admin/ruangan/tambah');
    }

    public function simpan()
    {
        $rules = [
            'nama_ruangan' => 'required',
            'gedung_lokasi' => 'required',
            'kapasitas' => 'required|integer|greater_than[0]',
            'pengelola' => 'required',
            'status_aktif' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $db = \Config\Database::connect();

        $db->table('ruangan')->insert([
            'nama_ruangan' => $this->request->getPost('nama_ruangan'),
            'gedung_lokasi' => $this->request->getPost('gedung_lokasi'),
            'kapasitas' => $this->request->getPost('kapasitas'),
            'pengelola' => $this->request->getPost('pengelola'),
            'status_aktif' => $this->request->getPost('status_aktif'),
        ]);

        return redirect()->to(base_url('admin/ruangan'))
            ->with('success', 'Ruangan berhasil ditambahkan.');
    }


    public function edit($id)
    {
        $db = \Config\Database::connect();

        $data['ruangan'] = $db->table('ruangan')
            ->where('id_ruangan', $id)
            ->get()
            ->getRowArray();

        if (!$data['ruangan']) {
            return redirect()->to(base_url('admin/ruangan'))
                ->with('error', 'Data ruangan tidak ditemukan.');
        }

        return view('admin/ruangan/edit', $data);
    }

    public function update($id)
    {
        $db = \Config\Database::connect();

        $ruangan = $db->table('ruangan')
            ->where('id_ruangan', $id)
            ->get()
            ->getRowArray();

        if (!$ruangan) {
            return redirect()->to(base_url('admin/ruangan'))
                ->with('error', 'Data ruangan tidak ditemukan.');
        }

        $rules = [
            'nama_ruangan' => 'required',
            'gedung_lokasi' => 'required',
            'kapasitas' => 'required|integer|greater_than[0]',
            'pengelola' => 'required',
            'status_aktif' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $db->table('ruangan')
            ->where('id_ruangan', $id)
            ->update([
                'nama_ruangan' => $this->request->getPost('nama_ruangan'),
                'gedung_lokasi' => $this->request->getPost('gedung_lokasi'),
                'kapasitas' => $this->request->getPost('kapasitas'),
                'pengelola' => $this->request->getPost('pengelola'),
                'status_aktif' => $this->request->getPost('status_aktif'),
            ]);

        return redirect()->to(base_url('admin/ruangan'))
            ->with('success', 'Data ruangan berhasil diperbarui.');
    }

    public function hapus($id)
    {
        $db = \Config\Database::connect();

        $ruangan = $db->table('ruangan')
            ->where('id_ruangan', $id)
            ->get()
            ->getRowArray();

        if (!$ruangan) {
            return redirect()->to(base_url('admin/ruangan'))
                ->with('error', 'Data ruangan tidak ditemukan.');
        }

        // Cegah penghapusan jika ruangan sudah digunakan
        $jumlahPeminjaman = $db->table('peminjaman_ruangan')
            ->where('id_ruangan', $id)
            ->countAllResults();

        $jumlahJadwal = $db->table('jadwal_ruangan')
            ->where('id_ruangan', $id)
            ->countAllResults();

        if ($jumlahPeminjaman > 0 || $jumlahJadwal > 0) {
            return redirect()->to(base_url('admin/ruangan'))
                ->with(
                    'error',
                    'Ruangan tidak dapat dihapus karena sudah memiliki data peminjaman atau jadwal.'
                );
        }

        $db->table('ruangan')
            ->where('id_ruangan', $id)
            ->delete();

        return redirect()->to(base_url('admin/ruangan'))
            ->with('success', 'Ruangan berhasil dihapus.');
    }
}
