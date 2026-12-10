<?php

namespace Modules\Production\Controllers;

use App\Controllers\BaseController;

class Home extends BaseController
{
    public function index()
    {
        return $this->render('Modules\Production\Views\index', [
            'title' => 'Produksi',
        ]);
    }
}