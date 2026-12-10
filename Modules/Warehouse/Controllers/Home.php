<?php

namespace Modules\Warehouse\Controllers;

use App\Controllers\BaseController;

class Home extends BaseController
{
    public function index()
    {
        return $this->render('Modules\Warehouse\Views\index', [
            'title' => 'Gudang',
        ]);
    }
}