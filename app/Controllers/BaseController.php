<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController
 *
 * Semua controller (inti maupun modul) mewarisi class ini.
 */
abstract class BaseController extends Controller
{
    /**
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    protected $helpers = ['url'];

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }

    /**
     * Apakah request ini meminta fragment konten saja (navigasi parsial)?
     */
    protected function isPartial(): bool
    {
        return config('Erp')->partialNavigation
            && $this->request->hasHeader('X-Partial');
    }

    /**
     * Render halaman dengan layout yang sesuai:
     *
     *  - request biasa    -> layouts/falcon_main    (sidebar + topbar + konten, penuh)
     *  - navigasi parsial -> layouts/falcon_partial (HANYA konten halaman)
     *
     * View halaman cukup memakai:   <?= $this->extend($pageLayout) ?>
     *
     * @param string $view nama view (boleh bernamespace, mis. 'Modules\HRM\Views\index')
     */
    protected function render(string $view, array $data = []): ResponseInterface
    {
        $partial = $this->isPartial();

        $data['pageLayout'] = $partial ? 'layouts/falcon_partial' : 'layouts/falcon_main';
        $data['isPartial']  = $partial;
        $data['title']    ??= config('Erp')->appName;

        $response = $this->response
            ->setBody(view($view, $data))
            ->setHeader('Vary', 'X-Partial');

        if ($partial) {
            // Request AJAX tidak dicatat CI4 sebagai "halaman sebelumnya", padahal
            // redirect()->back() (mis. validasi form gagal) membutuhkannya.
            session()->set('_ci_previous_url', (string) $this->request->getUri());

            $response
                ->setHeader('X-Partial-Response', '1')
                ->setHeader('X-Page-Title', rawurlencode($data['title'] . ' - ' . config('Erp')->appName));
        }

        return $response;
    }
}
