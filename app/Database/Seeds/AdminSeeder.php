<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Bootstrap the first administrator from deployment environment variables.
     *
     * Required:
     * ERP_BOOTSTRAP_ADMIN_USERNAME
     * ERP_BOOTSTRAP_ADMIN_EMAIL
     * ERP_BOOTSTRAP_ADMIN_PASSWORD
     */
    public function run()
    {
        $username = trim((string) env('ERP_BOOTSTRAP_ADMIN_USERNAME', ''));
        $email    = trim((string) env('ERP_BOOTSTRAP_ADMIN_EMAIL', ''));
        $password = (string) env('ERP_BOOTSTRAP_ADMIN_PASSWORD', '');
        $fullName = trim((string) env('ERP_BOOTSTRAP_ADMIN_NAME', 'Administrator'));

        if ($username === '' || $email === '' || $password === '') {
            throw new RuntimeException(
                'Set ERP_BOOTSTRAP_ADMIN_USERNAME, ERP_BOOTSTRAP_ADMIN_EMAIL, and ERP_BOOTSTRAP_ADMIN_PASSWORD before running AdminSeeder.'
            );
        }

        if (mb_strlen($username) < 3 || mb_strlen($username) > 100
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || mb_strlen($password) < 12 || mb_strlen($password) > 255) {
            throw new RuntimeException('Bootstrap administrator credentials do not meet the required format or password length.');
        }

        $users = $this->db->table('users');
        $existing = $users
            ->groupStart()
                ->where('username', $username)
                ->orWhere('email', $email)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if ($existing !== null) {
            // Idempotent: never overwrite an existing account or its password.
            return;
        }

        $now = date('Y-m-d H:i:s');
        $users->insert([
            'username'   => $username,
            'email'      => $email,
            'password'   => password_hash($password, PASSWORD_DEFAULT),
            'full_name'  => $fullName !== '' ? $fullName : 'Administrator',
            'role'       => 'admin',
            'status'     => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
