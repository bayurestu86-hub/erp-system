<?php

namespace Modules\Inventory\Controllers;

use App\Controllers\BaseController;

class Home extends BaseController
{
    public function index()
    {
        return $this->render('Modules\Inventory\Views\index', [
            'title' => 'Inventori',
        ]);
    }
}