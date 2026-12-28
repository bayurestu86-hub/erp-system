<?php

namespace App\Controllers;

use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class Auth extends BaseController
{
    protected UserModel $userModel;
    protected $session;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->session   = session();
    }

    // ------------------------------------------------------------------
    // Login
    // ------------------------------------------------------------------

    public function login()
    {
        if ($this->session->get('is_logged_in')) {
            return $this->afterLoginRedirect();
        }

        return view('auth/falcon_login', ['title' => 'Login']);
    }

    public function processLogin()
    {
        $username = $this->request->getPost('username');
        $password = $this->request->getPost('password');

        if (! $this->validate([
            'username' => 'required',
            'password' => 'required',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $user = $this->userModel->getUserByUsername($username);

        if (! $user) {
            return redirect()->back()->with('error', 'Username atau password salah');
        }

        if ($user['status'] !== 'active') {
            return redirect()->back()->with('error', 'Akun Anda tidak aktif');
        }

        if (! $this->userModel->verifyPassword($password, $user['password'])) {
            return redirect()->back()->with('error', 'Username atau password salah');
        }

        $this->userModel->updateLastLogin($user['id']);

        // ID session baru setelah login (mencegah session fixation).
        $this->session->regenerate();
        $this->session->set([
            'user_id'       => $user['id'],
            'username'      => $user['username'],
            'email'         => $user['email'],
            'full_name'     => $user['full_name'],
            'role'          => $user['role'],
            'is_logged_in'  => true,
            'is_locked'     => false,
            'last_activity' => time(),
        ]);

        return redirect()->to('/dashboard')->with('success', 'Selamat datang ' . $user['full_name']);
    }

    // ------------------------------------------------------------------
    // Register
    // ------------------------------------------------------------------

    public function register()
    {
        if ($this->session->get('is_logged_in')) {
            return $this->afterLoginRedirect();
        }

        if (! config('Erp')->allowRegistration) {
            return redirect()->to('/auth/login')->with('error', 'Pendaftaran mandiri dinonaktifkan. Hubungi administrator untuk membuat akun.');
        }

        return view('auth/falcon_register', ['title' => 'Register']);
    }

    public function processRegister()
    {
        if (! config('Erp')->allowRegistration) {
            return redirect()->to('/auth/login')->with('error', 'Pendaftaran mandiri dinonaktifkan. Hubungi administrator untuk membuat akun.');
        }

        $data = [
            'username'         => $this->request->getPost('username'),
            'email'            => $this->request->getPost('email'),
            'password'         => $this->request->getPost('password'),
            'password_confirm' => $this->request->getPost('password_confirm'),
            'full_name'        => $this->request->getPost('full_name'),
            'role'             => 'user',
            'status'           => 'active',
        ];

        if (! $this->validate([
            'username'         => 'required|alpha_numeric_space|min_length[3]|max_length[100]|is_unique[users.username]',
            'email'            => 'required|valid_email|is_unique[users.email]',
            'password'         => 'required|min_length[12]|max_length[255]',
            'password_confirm' => 'required|matches[password]',
            'full_name'        => 'required|max_length[255]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        if ($this->userModel->insert($data)) {
            return redirect()->to('/auth/login')->with('success', 'Registrasi berhasil. Silakan login.');
        }

        return redirect()->back()->withInput()->with('error', 'Registrasi gagal. Silakan coba lagi.');
    }

    // ------------------------------------------------------------------
    // Logout
    // ------------------------------------------------------------------

    public function logout()
    {
        $this->session->destroy();

        return redirect()->to('/auth/signed-out');
    }

    /** Halaman "See you again!" setelah logout. */
    public function signedOut()
    {
        if ($this->session->get('is_logged_in')) {
            return $this->afterLoginRedirect();
        }

        return $this->noStore(view('auth/falcon_logout', ['title' => 'Logout']));
    }

    // ------------------------------------------------------------------
    // Lock screen
    // ------------------------------------------------------------------

    /**
     * Mengunci layar. Dipanggil dari tombol lock di topbar dan auto-lock.
     * ?next=<path> = halaman yang akan dibuka lagi setelah unlock.
     */
    public function lock()
    {
        if (! $this->session->get('is_logged_in')) {
            return redirect()->to('/auth/login');
        }

        if (! $this->session->get('is_locked')) {
            $this->session->set([
                'is_locked' => true,
                'locked_at' => time(),
                'lock_next' => $this->safeNext($this->request->getGet('next')),
            ]);
        }

        return redirect()->to('/auth/lock-screen');
    }

    public function lockScreen()
    {
        if (! $this->session->get('is_logged_in')) {
            return redirect()->to('/auth/login');
        }

        if (! $this->session->get('is_locked')) {
            return redirect()->to('/dashboard');
        }

        $fullName = (string) ($this->session->get('full_name') ?: $this->session->get('username'));

        return $this->noStore(view('auth/falcon_lock', [
            'title'    => 'Lock Screen',
            'fullName' => $fullName,
            'initial'  => mb_strtoupper(mb_substr($fullName, 0, 1)),
        ]));
    }

    public function unlock()
    {
        if (! $this->session->get('is_logged_in')) {
            return redirect()->to('/auth/login');
        }

        if (! $this->session->get('is_locked')) {
            return $this->afterLoginRedirect();
        }

        $password = (string) $this->request->getPost('password');
        $user     = $this->userModel->find($this->session->get('user_id'));

        // Akun dihapus / dinonaktifkan saat layar terkunci -> keluarkan.
        if (! $user || $user['status'] !== 'active') {
            $this->session->destroy();

            return redirect()->to('/auth/login')->with('error', 'Akun Anda tidak aktif');
        }

        if ($password === '' || ! $this->userModel->verifyPassword($password, $user['password'])) {
            $attempts = (int) $this->session->get('unlock_attempts') + 1;
            $max      = config('Erp')->unlockMaxAttempts;

            if ($attempts >= $max) {
                $this->session->destroy();

                return redirect()->to('/auth/login')
                    ->with('error', 'Terlalu banyak percobaan salah. Silakan login kembali.');
            }

            $this->session->set('unlock_attempts', $attempts);

            return redirect()->to('/auth/lock-screen')
                ->with('error', 'Password salah. Sisa percobaan: ' . ($max - $attempts));
        }

        $next = $this->session->get('lock_next');

        $this->session->remove(['is_locked', 'locked_at', 'lock_next', 'unlock_attempts']);
        $this->session->set(['is_locked' => false, 'last_activity' => time()]);

        return redirect()->to($next ? site_url($next) : site_url('dashboard'));
    }

    /**
     * Heartbeat: browser memberi tahu server bahwa user masih aktif.
     * (Filter 'auth' sudah memperbarui last_activity dan menolak bila terkunci.)
     */
    public function ping(): ResponseInterface
    {
        return $this->response->setJSON(['ok' => true])->setHeader('Cache-Control', 'no-store');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function afterLoginRedirect()
    {
        return redirect()->to($this->session->get('is_locked') ? '/auth/lock-screen' : '/dashboard');
    }

    private function noStore(string $html): ResponseInterface
    {
        return $this->response
            ->setBody($html)
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->setHeader('Pragma', 'no-cache');
    }

    /**
     * Validasi parameter ?next= agar tidak jadi open redirect.
     * Hanya path di aplikasi ini yang diterima; hasilnya relatif terhadap baseURL.
     */
    private function safeNext(?string $next): ?string
    {
        if ($next === null) {
            return null;
        }

        $next = trim($next);

        if ($next === '' || $next[0] !== '/' || str_starts_with($next, '//')
            || str_contains($next, '\\') || preg_match('/[\x00-\x1F\x7F]/', $next)) {
            return null;
        }

        $basePath = rtrim((string) parse_url(base_url(), PHP_URL_PATH), '/');

        if ($basePath !== '') {
            if (! str_starts_with($next, $basePath . '/') && $next !== $basePath) {
                return null;
            }

            $next = substr($next, strlen($basePath));
        }

        $next = ltrim($next, '/');

        // Jangan kembali ke halaman auth, dan hindari alamat kosong.
        if ($next === '' || str_starts_with($next, 'auth/')) {
            return null;
        }

        return $next;
    }
}
