<?php

declare(strict_types=1);

namespace App\Home;

use App\Auth\AuthSession;
use App\Dashboard\DashboardPinRepository;
use App\Dashboard\DashboardService;
use App\Shared\Database\Database;
use App\Shared\Http\Csrf;
use App\Shared\Http\Request;
use App\Shared\View\Renderer;

final class HomeController {
    public Renderer $renderer;
    private DashboardService $dashboard;
    private Csrf $csrf;

    public function __construct() {
        $this->renderer = new Renderer();
        $this->dashboard = new DashboardService(
            new DashboardPinRepository(Database::pdo(), (new AuthSession())->requireUserId()),
        );
        $this->csrf = Csrf::make();
    }

    public function getHome(Request $request): void {
        $this->renderer->render('home/homepage', [
            ...$this->dashboard->dashboard(),
            'csrf' => $this->csrf,
        ]);
    }
}
