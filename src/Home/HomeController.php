<?php

declare(strict_types=1);

namespace App\Home;

use App\Shared\Http\Request;
use App\Shared\View\Renderer;

final class HomeController {
    public Renderer $renderer;

    public function __construct() {
        $this->renderer = new Renderer();
    }

    public function getHome(Request $request): void {
        $this->renderer->render('home/homepage', null);
    }
}
