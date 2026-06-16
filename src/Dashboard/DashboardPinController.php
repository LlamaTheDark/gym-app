<?php

declare(strict_types=1);

namespace App\Dashboard;

use App\Auth\AuthSession;
use App\Shared\Database\Database;
use App\Shared\Http\Csrf;
use App\Shared\Http\Flash;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Support\ValidationException;

final class DashboardPinController {
    private DashboardService $service;
    private Csrf $csrf;
    private Flash $flash;

    public function __construct() {
        $this->service = new DashboardService(
            new DashboardPinRepository(Database::pdo(), (new AuthSession())->requireUserId()),
        );
        $this->csrf = Csrf::make();
        $this->flash = new Flash();
    }

    public function store(Request $request): void {
        $this->csrf->requireValid($request);

        try {
            $this->service->pin((string) ($request->post['type'] ?? ''), $request->post['id'] ?? null);
            $this->flash->success('Pinned to dashboard.');
        } catch (ValidationException $e) {
            $this->flash->error($e->errors[0] ?? 'Could not pin item.');
        }

        Response::redirect($this->redirectTo($request));
    }

    public function delete(Request $request): void {
        $this->csrf->requireValid($request);

        try {
            $this->service->unpin((string) ($request->post['type'] ?? ''), $request->post['id'] ?? null);
            $this->flash->success('Removed from dashboard.');
        } catch (ValidationException $e) {
            $this->flash->error($e->errors[0] ?? 'Could not remove pin.');
        }

        Response::redirect($this->redirectTo($request));
    }

    private function redirectTo(Request $request): string {
        $redirect = (string) ($request->post['redirect_to'] ?? '/');

        if ($redirect === '' || !str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            return '/';
        }

        return $redirect;
    }
}
