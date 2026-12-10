<?php

namespace App\Controllers;

class Configuration extends BaseController
{
    public function save()
    {
        if (session('role') !== 'admin') {
            return redirect()->to('/dashboard')->with('error', 'Anda tidak memiliki akses konfigurasi');
        }

        $rules = [
            'app_name'            => 'required|min_length[2]|max_length[100]',
            'app_tagline'         => 'required|max_length[255]',
            'lock_timeout'        => 'required|integer',
            'lock_warning'        => 'required|integer',
            'lock_grace'          => 'required|integer',
            'unlock_max_attempts' => 'required|integer',
            'theme'               => 'permit_empty|in_list[light,dark,auto]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $logoPath = (string) config('Erp')->logo;
        $oldLogo = $logoPath;
        $uploadedLogoFile = null;
        $logoFile = $this->request->getFile('logo');

        if ($logoFile && $logoFile->isValid() && ! $logoFile->hasMoved()) {
            $allowedExtensions = ['png', 'jpg', 'jpeg', 'webp'];
            $extension = strtolower($logoFile->getClientExtension());

            if (! in_array($extension, $allowedExtensions, true)) {
                return redirect()->back()->withInput()->with('error', 'Logo harus berformat PNG, JPG, atau WEBP');
            }

            if ($logoFile->getSize() > 2 * 1024 * 1024) {
                return redirect()->back()->withInput()->with('error', 'Ukuran logo maksimal 2 MB');
            }

            $mime = $logoFile->getClientMimeType();
            if (! str_starts_with($mime, 'image/')) {
                return redirect()->back()->withInput()->with('error', 'File logo tidak valid');
            }

            $uploadDirectory = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'img';
            if (! is_dir($uploadDirectory)) {
                mkdir($uploadDirectory, 0755, true);
            }

            $fileName = 'logo-app-' . bin2hex(random_bytes(8)) . '.' . $extension;
            if (! $logoFile->move($uploadDirectory, $fileName)) {
                return redirect()->back()->withInput()->with('error', 'Logo gagal diunggah');
            }

            $logoPath = 'assets/img/' . $fileName;
            $uploadedLogoFile = $uploadDirectory . DIRECTORY_SEPARATOR . $fileName;

        }

        $values = [
            'erp.appName'          => (string) $this->request->getPost('app_name'),
            'erp.appTagline'       => (string) $this->request->getPost('app_tagline'),
            'erp.logo'             => $logoPath,
            'erp.partialNavigation'=> $this->request->getPost('partial_navigation') ? 'true' : 'false',
            'erp.allowRegistration'=> $this->request->getPost('allow_registration') ? 'true' : 'false',
            'erp.lockTimeout'      => (string) (int) $this->request->getPost('lock_timeout'),
            'erp.lockWarning'      => (string) (int) $this->request->getPost('lock_warning'),
            'erp.lockGrace'        => (string) (int) $this->request->getPost('lock_grace'),
            'erp.unlockMaxAttempts'=> (string) (int) $this->request->getPost('unlock_max_attempts'),
        ];

        if (! $this->updateEnv($values)) {
            if ($uploadedLogoFile && is_file($uploadedLogoFile)) {
                unlink($uploadedLogoFile);
            }
            return redirect()->back()->with('error', 'Konfigurasi gagal disimpan');
        }

        if ($logoPath !== $oldLogo && str_starts_with($oldLogo, 'assets/img/logo-app-')) {
            $oldFile = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $oldLogo);
            if (is_file($oldFile)) {
                unlink($oldFile);
            }
        }

        return redirect()->to('/dashboard')
            ->with('success', 'Konfigurasi berhasil disimpan');
    }

    private function updateEnv(array $values): bool
    {
        $path = ROOTPATH . '.env';
        $content = is_file($path) ? file_get_contents($path) : '';

        if ($content === false) {
            return false;
        }

        foreach ($values as $key => $value) {
            $envValue = $this->formatEnvValue((string) $value);
            $pattern = '/^' . preg_quote($key, '/') . '\s*=.*$/m';
            $line = $key . ' = ' . $envValue;

            if (preg_match($pattern, $content)) {
                $content = preg_replace($pattern, $line, $content);
            } else {
                $content = rtrim($content) . PHP_EOL . $line . PHP_EOL;
            }
        }

        return file_put_contents($path, $content, LOCK_EX) !== false;
    }

    private function formatEnvValue(string $value): string
    {
        if (in_array(strtolower($value), ['true', 'false'], true) || ctype_digit($value)) {
            return strtolower($value);
        }

        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $value) . '"';
    }
}
