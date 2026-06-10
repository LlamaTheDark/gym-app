<?php

namespace App\Home;

use App\Shared\View\Renderer;

final class HomeController {
    public Renderer $renderer;

    public function __construct() {
        $this->renderer = new Renderer();
    }

    public function getHome() {
        $this->renderer->render('home/homepage', null);
    }
}
