<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Melindungi route yang butuh login.
 *
 *  - belum login            -> halaman login
 *  - layar sedang dikunci   -> halaman lock screen
 *  - idle melewati batas    -> layar dikunci (jaring pengaman di sisi server)
 *
 * Pemakaian di route:  ['filter' => 'auth']  atau  ['filter' => 'auth:admin,manager']
 * (argumen setelah ":" = daftar role yang diizinkan).
 *
 * Untuk request AJAX / navigasi parsial, respon berupa status 401 (belum login)
 * atau 423 (terkunci) + header X-Redirect, supaya JavaScript melakukan
 * redirect penuh ke halaman yang tepat.
 */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        helper('url');

        $session = session();
        $erp     = config('Erp');

        if (! $session->get('is_logged_in')) {
            return $this->deny($request, 'auth/login', 401, 'Sesi Anda berakhir. Silakan login kembali.');
        }

        // Jaring pengaman idle di sisi server (JS auto-lock tetap yang utama).
        if (! $session->get('is_locked') && $erp->lockTimeout > 0) {
            $last = (int) ($session->get('last_activity') ?? time());

            if (time() - $last > $erp->lockTimeout + $erp->lockGrace) {
                $session->set([
                    'is_locked' => true,
                    'locked_at' => time(),
                    'lock_next' => $this->isFullPageGet($request) ? $this->currentPath($request) : null,
                ]);
            }
        }

        if ($session->get('is_locked')) {
            return $this->deny($request, 'auth/lock-screen', 423);
        }

        if (! empty($arguments) && ! in_array($session->get('role'), $arguments, true)) {
            return $this->deny($request, 'dashboard', 403, 'Anda tidak memiliki akses ke halaman tersebut.');
        }

        $session->set('last_activity', time());

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Halaman setelah login tidak boleh di-cache: tombol "Back" setelah logout
        // atau lock tidak boleh menampilkan isi halaman lama.
        return $response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, private')
            ->setHeader('Pragma', 'no-cache');
    }

    private function deny(RequestInterface $request, string $path, int $status, ?string $message = null)
    {
        if ($this->wantsPartial($request)) {
            if ($message) {
                session()->setFlashdata('error', $message);
            }

            return service('response')
                ->setStatusCode($status)
                ->setHeader('X-Redirect', site_url($path))
                ->setBody('');
        }

        $redirect = redirect()->to(site_url($path));

        return $message ? $redirect->with('error', $message) : $redirect;
    }

    private function wantsPartial(RequestInterface $request): bool
    {
        return $request->hasHeader('X-Partial') || $request->hasHeader('X-Requested-With');
    }

    private function isFullPageGet(RequestInterface $request): bool
    {
        return strtolower($request->getMethod()) === 'get' && ! $this->wantsPartial($request);
    }

    /** Path request saat ini, relatif terhadap baseURL (tanpa slash depan), termasuk query. */
    private function currentPath(RequestInterface $request): string
    {
        $path  = $request instanceof IncomingRequest ? trim($request->getPath(), '/') : '';
        $query = $request instanceof IncomingRequest ? $request->getUri()->getQuery() : '';

        return $query !== '' ? $path . '?' . $query : $path;
    }
}
