<?php

namespace Modules\HRM\Controllers;

use App\Controllers\BaseController;

class Home extends BaseController
{
    public function index()
    {
        return $this->render('Modules\HRM\Views\index', [
            'title' => 'SDM (HRM)',
        ]);
    }
}