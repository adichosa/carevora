<?php

namespace App\Controllers\SuperAdmin;

use App\Controllers\BaseController;

class Dashboard extends BaseController
{
    public function index()
    {
        $database = db_connect();
        $totalTenants = $database->table('tenants')->countAllResults();
        $activeTenants = $database->table('tenants')->where('status', 'active')->countAllResults();
        $totalUsers = $database->table('users')->where('is_super_admin', 0)->countAllResults();

        return view('superadmin/dashboard', [
            'title' => 'Dashboard',
            'totalTenants' => $totalTenants,
            'activeTenants' => $activeTenants,
            'totalUsers' => $totalUsers,
        ]);
    }
}
