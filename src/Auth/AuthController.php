<?php

declare(strict_types=1);

namespace App\Auth;

use App\Shared\Database\Database;
use App\Shared\Http\Csrf;
use App\Shared\Http\Flash;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Support\ValidationException;
use App\Shared\View\Renderer;

final class AuthController {
    private Renderer $renderer;
    private AuthService $service;
    private AuthSession $auth;
    private Csrf $csrf;
    private Flash $flash;

    public function __construct() {
        $this->renderer = new Renderer();
        $this->auth = new AuthSession();
        $this->service = new AuthService(new AuthRepository(Database::pdo()), $this->auth);
        $this->csrf = Csrf::make();
        $this->flash = new Flash();
    }

    public function loginForm(Request $request): void {
        if ($this->auth->isLoggedIn()) {
            Response::redirect('/');
        }

        $this->renderer->render('auth/login', [
            'csrf' => $this->csrf,
            'old' => ['next' => $this->service->cleanNext($request->input('next', '/'))],
            'errors' => [],
        ]);
    }

    public function login(Request $request): void {
        $this->csrf->requireValid($request);
        $next = $this->service->cleanNext($request->post['next'] ?? '/');

        try {
            $this->service->login($request->post);
            $this->flash->success('Signed in.');
            Response::redirect($next);
        } catch (ValidationException $e) {
            $this->renderer->render('auth/login', [
                'csrf' => $this->csrf,
                'old' => [
                    'email' => $request->post['email'] ?? '',
                    'next' => $next,
                ],
                'errors' => $e->errors,
            ]);
        }
    }

    public function registerForm(Request $request): void {
        if ($this->auth->isLoggedIn()) {
            Response::redirect('/');
        }

        $this->renderer->render('auth/register', [
            'csrf' => $this->csrf,
            'old' => [],
            'errors' => [],
        ]);
    }

    public function register(Request $request): void {
        $this->csrf->requireValid($request);

        try {
            $this->service->register($request->post);
            $this->flash->success('Account created.');
            Response::redirect('/');
        } catch (ValidationException $e) {
            $this->renderer->render('auth/register', [
                'csrf' => $this->csrf,
                'old' => ['email' => $request->post['email'] ?? ''],
                'errors' => $e->errors,
            ]);
        }
    }

    public function logout(Request $request): void {
        $this->csrf->requireValid($request);
        $this->service->logout();
        Response::redirect('/login');
    }
}
