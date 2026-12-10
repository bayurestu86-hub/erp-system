<?php

namespace Modules\User\Controllers;

use App\Controllers\BaseController;
use App\Models\UserModel;

class User extends BaseController
{
    protected UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index()
    {
        return $this->render('Modules\User\Views\index', [
            'title' => 'Manajemen Pengguna',
        ]);
    }

    public function create()
    {
        return $this->render('Modules\User\Views\create', [
            'title'      => 'Tambah Pengguna',
            'user'       => null,
            'isEdit'     => false,
            'formAction' => site_url('user/store'),
        ]);
    }

    public function store()
    {
        if (! $this->validate(['confirm_password' => 'required|matches[password]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = [
            'username'  => $this->request->getPost('username'),
            'email'     => $this->request->getPost('email'),
            'password'  => $this->request->getPost('password'),
            'full_name' => $this->request->getPost('full_name'),
            'phone'     => $this->request->getPost('phone'),
            'role'      => $this->request->getPost('role'),
            'status'    => $this->request->getPost('status'),
        ];

        if ($this->userModel->insert($data)) {
            return redirect()->to('/user')->with('success', 'Pengguna berhasil ditambahkan');
        }

        return redirect()->back()->withInput()->with('errors', $this->userModel->errors());
    }

    public function edit($id)
    {
        $user = $this->userModel->find($id);

        if (! $user) {
            return redirect()->to('/user')->with('error', 'Pengguna tidak ditemukan');
        }

        return $this->render('Modules\User\Views\edit', [
            'title'      => 'Ubah Pengguna',
            'user'       => $user,
            'isEdit'     => true,
            'formAction' => site_url('user/update/' . $user['id']),
        ]);
    }

    public function update($id)
    {
        $data = [
            // id dibutuhkan agar placeholder {id} di is_unique[...] terisi
            // (kalau tidak, user lama dianggap duplikat dirinya sendiri).
            'id'        => (int) $id,
            'username'  => $this->request->getPost('username'),
            'email'     => $this->request->getPost('email'),
            'full_name' => $this->request->getPost('full_name'),
            'phone'     => $this->request->getPost('phone'),
            'role'      => $this->request->getPost('role'),
            'status'    => $this->request->getPost('status'),
        ];

        $password = $this->request->getPost('password');

        if (! empty($password)) {
            if (! $this->validate(['confirm_password' => 'required|matches[password]'])) {
                return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
            }

            $data['password'] = $password;
        }

        if ($this->userModel->update($id, $data)) {
            return redirect()->to('/user')->with('success', 'Pengguna berhasil diperbarui');
        }

        return redirect()->back()->withInput()->with('errors', $this->userModel->errors());
    }

    public function delete($id)
    {
        if ($id == session()->get('user_id')) {
            return redirect()->to('/user')->with('error', 'Tidak dapat menghapus akun sendiri');
        }

        if ($this->userModel->delete($id)) {
            return redirect()->to('/user')->with('success', 'Pengguna berhasil dihapus');
        }

        return redirect()->to('/user')->with('error', 'Gagal menghapus pengguna');
    }

    /** Endpoint server-side DataTables. */
    public function datatable()
    {
        $draw        = max(0, (int) $this->request->getPost('draw'));
        $start       = max(0, (int) $this->request->getPost('start'));
        $requestedLength = (int) $this->request->getPost('length');
        $length      = $requestedLength === -1 ? -1 : min(100, max(1, $requestedLength));
        $searchData  = $this->request->getPost('search');
        $search      = is_array($searchData) ? trim((string) ($searchData['value'] ?? '')) : '';
        $orderData   = $this->request->getPost('order');
        $orderColumn = (int) ($orderData[0]['column'] ?? 1);
        $orderDir    = strtoupper((string) ($orderData[0]['dir'] ?? 'ASC'));

        $columns = [
            1 => 'username',
            2 => 'email',
            3 => 'role',
            4 => 'status',
            5 => 'last_login',
        ];
        $orderBy = $columns[$orderColumn] ?? 'username';
        $orderDir = $orderDir === 'DESC' ? 'DESC' : 'ASC';

        $db      = \Config\Database::connect();
        $builder = $db->table('users');

        if (! empty($search)) {
            $builder->groupStart()
                ->like('username', $search)
                ->orLike('email', $search)
                ->orLike('full_name', $search)
                ->groupEnd();
        }

        $totalRecords    = $db->table('users')->countAllResults();
        $filteredRecords = $builder->countAllResults(false);

        $builder->orderBy($orderBy, $orderDir);
        if ($length !== -1) {
            $builder->limit($length, $start);
        }
        $users = $builder->get()
            ->getResultArray();

        // Hash password tidak boleh ikut dikirim ke browser.
        foreach ($users as &$user) {
            unset($user['password']);
        }

        return $this->response->setJSON([
            'draw'            => $draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data'            => $users,
        ]);
    }
}
