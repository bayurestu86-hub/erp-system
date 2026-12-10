<?php

namespace App\Controllers;

use App\Libraries\ModuleManager;
use App\Models\UserModel;

class Dashboard extends BaseController
{
    public function index()
    {
        $stats = null;

        // Ringkasan pengguna hanya untuk admin.
        if (session('role') === 'admin') {
            $users = new UserModel();
            $stats = [
                'total_users'  => $users->countAll(),
                'active_users' => $users->where('status', 'active')->countAllResults(),
                'admin_users'  => $users->where('role', 'admin')->countAllResults(),
            ];
        }

        return $this->render('dashboard/falcon_index', [
            'title'   => 'Dashboard',
            'stats'   => $stats,
            'modules' => ModuleManager::all(),
        ]);
    }
}
