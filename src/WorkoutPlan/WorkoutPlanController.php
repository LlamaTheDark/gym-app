<?php

declare(strict_types=1);

namespace App\WorkoutPlan;

use App\Auth\AuthSession;
use App\Exercise\ExerciseRepository;
use App\Shared\Database\Database;
use App\Shared\Http\Csrf;
use App\Shared\Http\Flash;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Support\ValidationException;
use App\Shared\View\Renderer;

final class WorkoutPlanController {
    private Renderer $renderer;
    private WorkoutPlanService $service;
    private Csrf $csrf;
    private Flash $flash;

    public function __construct() {
        $pdo = Database::pdo();
        $userId = (new AuthSession())->requireUserId();
        $this->renderer = new Renderer();
        $this->service = new WorkoutPlanService(
            new WorkoutPlanRepository($pdo, $userId),
            new ExerciseRepository($pdo, $userId),
        );
        $this->csrf = Csrf::make();
        $this->flash = new Flash();
    }

    public function index(Request $request): void {
        $this->renderIndex();
    }

    public function create(Request $request): void {
        $this->renderForm([], []);
    }

    public function store(Request $request): void {
        $this->csrf->requireValid($request);
        try {
            $id = $this->service->create($request->post);
            $this->flash->success('Workout plan created.');
            Response::redirect('/workout-plans/' . $id);
        } catch (ValidationException $e) {
            $this->renderForm($request->post, $e->errors);
        }
    }

    public function storeFromLog(Request $request): void {
        $this->csrf->requireValid($request);
        try {
            $id = $this->service->createFromLogDay($request->post);
            $this->flash->success('Workout plan created from exercise logs.');
            Response::redirect('/workout-plans/' . $id);
        } catch (ValidationException $e) {
            $this->renderIndex($e->errors, $request->post);
        }
    }

    public function show(Request $request, string $id): void {
        try {
            $this->renderer->render('workoutplans/view-workout-plan', [
                ...$this->service->detail((int) $id),
                'csrf' => $this->csrf,
            ]);
        } catch (ValidationException) {
            Response::abort(404, 'Workout plan not found');
        }
    }

    public function edit(Request $request, string $id): void {
        try {
            $plan = $this->service->requirePlan((int) $id);
        } catch (ValidationException) {
            Response::abort(404, 'Workout plan not found');
        }
        $this->renderForm($plan, [], (int) $id);
    }

    public function update(Request $request, string $id): void {
        $this->csrf->requireValid($request);
        try {
            $this->service->update((int) $id, $request->post);
            $this->flash->success('Workout plan updated.');
            Response::redirect('/workout-plans/' . (int) $id);
        } catch (ValidationException $e) {
            $this->renderForm($request->post, $e->errors, (int) $id);
        }
    }

    public function delete(Request $request, string $id): void {
        $this->csrf->requireValid($request);
        try {
            $this->service->delete((int) $id);
            $this->flash->success('Workout plan deleted.');
            Response::redirect('/workout-plans');
        } catch (ValidationException) {
            Response::abort(404, 'Workout plan not found');
        }
    }

    public function enactForm(Request $request, string $id): void {
        try {
            $plan = $this->service->requirePlan((int) $id);
        } catch (ValidationException) {
            Response::abort(404, 'Workout plan not found');
        }
        $this->renderEnact($plan, [], []);
    }

    public function enact(Request $request, string $id): void {
        $this->csrf->requireValid($request);
        try {
            $this->service->enact((int) $id, $request->post);
            $this->flash->success('Workout plan added to the exercise log.');
            Response::redirect('/exercise-log');
        } catch (ValidationException $e) {
            try {
                $plan = $this->service->requirePlan((int) $id);
            } catch (ValidationException) {
                Response::abort(404, 'Workout plan not found');
            }
            $this->renderEnact($plan, $request->post, $e->errors);
        }
    }

    /** @param string[] $errors @param array<string, mixed> $sourceOld */
    private function renderIndex(array $errors = [], array $sourceOld = []): void {
        $this->renderer->render('workoutplans/view-workout-plans', [
            'plans' => $this->service->all(),
            'csrf' => $this->csrf,
            'errors' => $errors,
            'sourceOld' => $sourceOld,
        ]);
    }

    /** @param array<string, mixed> $old @param string[] $errors */
    private function renderForm(array $old, array $errors, ?int $id = null): void {
        $this->renderer->render('workoutplans/workout-plan-form', [
            'exercises' => $this->service->exercises(),
            'csrf' => $this->csrf,
            'old' => $old,
            'errors' => $errors,
            'formAction' => $id === null ? '/workout-plans' : '/workout-plans/' . $id . '/update',
            'heading' => $id === null ? 'Create workout plan' : 'Edit workout plan',
            'submitLabel' => $id === null ? 'Create plan' : 'Save plan',
            'cancelUrl' => $id === null ? '/workout-plans' : '/workout-plans/' . $id,
        ]);
    }

    /** @param array<string, mixed> $plan @param array<string, mixed> $old @param string[] $errors */
    private function renderEnact(array $plan, array $old, array $errors): void {
        $this->renderer->render('workoutplans/enact-workout-plan', [
            'plan' => $plan,
            'csrf' => $this->csrf,
            'old' => $old,
            'errors' => $errors,
        ]);
    }
}
