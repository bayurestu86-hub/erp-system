<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * php spark make:module HRM --title "Human Resources" --icon "fas fa-users" --order 20
 *
 * Membuat kerangka modul ERP di Modules/<Nama>/ lengkap dengan manifest,
 * route, controller, dan view contoh. Modul langsung muncul di sidebar.
 */
class MakeModule extends BaseCommand
{
    protected $group       = 'Generators';
    protected $name        = 'make:module';
    protected $description = 'Membuat kerangka modul ERP baru di folder Modules/.';
    protected $usage       = 'make:module <Nama> [options]';
    protected $arguments   = [
        'Nama' => 'Nama modul dalam StudlyCaps, mis. HRM, Production, Warehouse.',
    ];
    protected $options = [
        '--title' => 'Judul di sidebar (default: Nama).',
        '--icon'  => 'Ikon FontAwesome (default: "fas fa-cube").',
        '--group' => 'Label grup di sidebar (default: "Modul").',
        '--order' => 'Urutan di sidebar, kecil = atas (default: 100).',
        '--force' => 'Timpa bila modul sudah ada.',
    ];

    public function run(array $params)
    {
        $name = $params[0] ?? CLI::prompt('Nama modul');

        if (! preg_match('/^[A-Z][A-Za-z0-9]*$/', (string) $name)) {
            CLI::error('Nama modul harus StudlyCaps dan hanya huruf/angka, mis. HRM atau Production.');

            return EXIT_USER_INPUT;
        }

        $dir = ROOTPATH . 'Modules' . DIRECTORY_SEPARATOR . $name;

        if (is_dir($dir) && CLI::getOption('force') === null) {
            CLI::error("Modul {$name} sudah ada. Gunakan --force untuk menimpa.");

            return EXIT_USER_INPUT;
        }

        $replace = [
            '{{name}}'  => $name,
            '{{slug}}'  => strtolower($name),
            '{{title}}' => addslashes((string) (CLI::getOption('title') ?: $name)),
            '{{icon}}'  => addslashes((string) (CLI::getOption('icon') ?: 'fas fa-cube')),
            '{{group}}' => addslashes((string) (CLI::getOption('group') ?: 'Modul')),
            '{{order}}' => (int) (CLI::getOption('order') ?: 100),
        ];

        $files = [
            'module.php'                          => $this->manifestStub(),
            'Config/Routes.php'                   => $this->routesStub(),
            'Controllers/Home.php'                => $this->controllerStub(),
            'Views/index.php'                     => $this->viewStub(),
            'Models/.gitkeep'                     => '',
            'Database/Migrations/.gitkeep'        => '',
        ];

        foreach ($files as $relative => $stub) {
            $path = $dir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

            if (! is_dir(dirname($path))) {
                mkdir(dirname($path), 0775, true);
            }

            file_put_contents($path, strtr($stub, $replace));
            CLI::write('  dibuat: ' . CLI::color("Modules/{$name}/{$relative}", 'green'));
        }

        CLI::newLine();
        CLI::write("Modul {$name} siap. Buka /" . strtolower($name) . ' di browser (sidebar ikut terisi otomatis).');

        return EXIT_SUCCESS;
    }

    private function manifestStub(): string
    {
        return <<<'PHP'
<?php

/**
 * Manifest modul {{name}}. Dibaca oleh App\Libraries\ModuleManager
 * untuk menyusun sidebar & dashboard. Hapus 'url' dan isi 'children'
 * bila modul punya beberapa halaman.
 */
return [
    'title'   => '{{title}}',
    'icon'    => '{{icon}}',
    'group'   => '{{group}}',
    'order'   => {{order}},
    'enabled' => true,
    'url'     => '{{slug}}',

    // 'roles'    => ['admin', 'manager'],   // sembunyikan menu untuk role lain
    // 'children' => [
    //     ['title' => 'Overview',  'url' => '{{slug}}'],
    //     ['title' => 'Employees', 'url' => '{{slug}}/employees'],
    // ],
];
PHP;
    }

    private function routesStub(): string
    {
        return <<<'PHP'
<?php

/**
 * Route modul {{name}}. Ditemukan otomatis oleh CodeIgniter.
 * Untuk membatasi role: ['filter' => 'auth:admin,manager'].
 *
 * @var \CodeIgniter\Router\RouteCollection $routes
 */
$routes->group('{{slug}}', [
    'namespace' => 'Modules\{{name}}\Controllers',
    'filter'    => 'auth',
], static function ($routes) {
    $routes->get('/', 'Home::index');
});
PHP;
    }

    private function controllerStub(): string
    {
        return <<<'PHP'
<?php

namespace Modules\{{name}}\Controllers;

use App\Controllers\BaseController;

class Home extends BaseController
{
    public function index()
    {
        return $this->render('Modules\{{name}}\Views\index', [
            'title' => '{{title}}',
        ]);
    }
}
PHP;
    }

    private function viewStub(): string
    {
        return <<<'PHP'
<?= $this->extend($pageLayout) ?>

<?= $this->section('content') ?>

<div class="card mb-3">
    <div class="card-body">
        <div class="row flex-between-center">
            <div class="col-sm-auto">
                <h5 class="mb-0"><span class="{{icon}} me-2 text-primary"></span>{{title}}</h5>
                <p class="fs-10 mb-0">Modul {{name}} siap dikembangkan.</p>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body fs-10">
        <p class="mb-2">Letak file modul ini:</p>
        <ul class="mb-0">
            <li><code>Modules/{{name}}/Controllers</code> &mdash; controller (extend <code>App\Controllers\BaseController</code>)</li>
            <li><code>Modules/{{name}}/Views</code> &mdash; view (mulai dengan <code>$this->extend($pageLayout)</code>)</li>
            <li><code>Modules/{{name}}/Models</code> &mdash; model</li>
            <li><code>Modules/{{name}}/Config/Routes.php</code> &mdash; route modul</li>
            <li><code>Modules/{{name}}/module.php</code> &mdash; menu sidebar</li>
        </ul>
    </div>
</div>

<?= $this->endSection() ?>
PHP;
    }
}
