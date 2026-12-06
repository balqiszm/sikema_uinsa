<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PenggunaModel;

class AkunController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $q = trim((string) $this->request->getGet('q'));
        $role = (int) $this->request->getGet('role');
        $org = (int) $this->request->getGet('org');
        $status = trim((string) $this->request->getGet('status'));

        $builder = $db->table('pengguna p')
            ->select('p.id_pengguna, p.nama, p.username_email, p.status_akun, p.id_role, p.id_organisasi, r.nama_role, o.nama_organisasi')
            ->join('role r', 'r.id_role = p.id_role')
            ->join('organisasi o', 'o.id_organisasi = p.id_organisasi', 'left');
        if ($q !== '') {
            $builder->groupStart()->like('p.nama', $q)->orLike('p.username_email', $q)->groupEnd();
        }
        if ($role > 0) $builder->where('p.id_role', $role);
        if ($org > 0) $builder->where('p.id_organisasi', $org);
        if (in_array($status, ['Aktif', 'Nonaktif', 'Diblokir'], true)) $builder->where('p.status_akun', $status);

        $builder->orderBy('p.id_pengguna', 'ASC');
        $pager = service('pager');
        $page = max(1, (int) $this->request->getGet('page_akun'));
        $perPage = in_array((int) $this->request->getGet('per_page'), [10, 25, 50, 100], true) ? (int) $this->request->getGet('per_page') : 10;
        $total = clone $builder;
        $totalCount = $total->countAllResults();
        $pager->makeLinks($page, $perPage, $totalCount, 'si_kema', 0, 'akun');
        $pengguna = $builder->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();
        return view('admin/akun/index', [
            'pengguna' => $pengguna,
            'pager' => $pager,
            'page' => $page,
            'pagerGroup' => 'akun',
            'roles' => $db->table('role')->orderBy('id_role', 'ASC')->get()->getResultArray(),
            'organisasi' => $db->table('organisasi')->where('status_aktif', 'Aktif')->orderBy('nama_organisasi', 'ASC')->get()->getResultArray(),
            'filters' => compact('q', 'role', 'org', 'status'),
        ]);
    }

    
    public function hapus($id)
    {
        $currentId = (int) session()->get('id_pengguna');
        if ((int) $id === $currentId) {
            return redirect()->to(base_url('admin/akun'))->with('error', 'Admin tidak dapat menghapus akun sendiri.');
        }
        $penggunaModel = new \App\Models\PenggunaModel();

        $akun = $penggunaModel->find($id);

        if (!$akun) {
            return redirect()->to(base_url('admin/akun'))
                ->with('error', 'Akun tidak ditemukan.');
        }

        $penggunaModel->delete($id);

        return redirect()->to(base_url('admin/akun'))
            ->with('success', 'Akun berhasil dihapus.');
    }   

}
