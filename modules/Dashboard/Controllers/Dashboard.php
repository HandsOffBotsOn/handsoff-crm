<?php

namespace Modules\Dashboard\Controllers;

use OneShot\Core\Controllers\App;

class Dashboard extends App
{
    public function index()
    {
        return redirect()->to('/app/desktop');
    }

}
