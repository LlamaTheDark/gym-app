<?php

declare(strict_types=1);

namespace App\Exercise;

use App\Auth\AuthSession;
use App\MuscleGroup\MuscleGroupCategoryRepository;
use App\MuscleGroup\MuscleGroupRepository;
use App\Shared\Database\Database;
use App\Shared\Http\Csrf;
use App\Shared\Http\Flash;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Support\ValidationException;
use App\Shared\View\Renderer;
use Throwable;

final class ExerciseController {
    private Renderer $renderer;
    private ExerciseService $service;
    private Csrf $csrf;
    private Flash $flash;

    public function __construct() {
        $pdo = Database::pdo();
        $userId = (new AuthSession())->requireUserId();

        $this->renderer = new Renderer();
        $this->service = new ExerciseService(
            new ExerciseRepository($pdo, $userId),
            new MuscleGroupRepository($pdo, $userId),
            new MuscleGroupCategoryRepository($pdo, $userId),
        );
        $this->csrf = Csrf::make();
        $this->flash = new Flash();
    }

    public function index(Request $request): void {
        $this->renderer->render('exercises/view-exercises', $this->service->exerciseIndexData($request->get));
    }

    public function create(Request $request): void {
        $this->renderer->render('exercises/create-exercise', [
            ...$this->service->exerciseFormData(),
            'csrf' => $this->csrf,
            'old' => [],
            'errors' => [],
        ]);
    }

    public function store(Request $request): void {
        $this->csrf->requireValid($request);

        try {
            $this->service->createExercise($request->post);
            $this->flash->success('Exercise created.');
            Response::redirect('/exercises');
        } catch (ValidationException $e) {
            $this->renderer->render('exercises/create-exercise', [
                ...$this->service->exerciseFormData(),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => $e->errors,
            ]);
        }
    }



    public function edit(Request $request, string $id): void {
        $exercise = $this->service->exerciseForEdit((int) $id);

        if ($exercise === null) {
            Response::abort();
        }

        $this->renderer->render('exercises/create-exercise', [
            ...$this->service->exerciseFormData(),
            'csrf' => $this->csrf,
            'old' => $exercise,
            'errors' => [],
            'formAction' => '/exercises/' . (int) $id . '/update',
            'heading' => 'Edit exercise',
            'intro' => 'Update the exercise name, muscle groups, and partial set credit for each group.',
            'submitLabel' => 'Update exercise',
            'cancelUrl' => '/exercises',
        ]);
    }

    public function update(Request $request, string $id): void {
        $this->csrf->requireValid($request);

        try {
            $this->service->updateExercise((int) $id, $request->post);
            $this->flash->success('Exercise updated.');
            Response::redirect('/exercises');
        } catch (ValidationException $e) {
            $this->renderer->render('exercises/create-exercise', [
                ...$this->service->exerciseFormData(),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => $e->errors,
                'formAction' => '/exercises/' . (int) $id . '/update',
                'heading' => 'Edit exercise',
                'intro' => 'Update the exercise name, muscle groups, and partial set credit for each group.',
                'submitLabel' => 'Update exercise',
                'cancelUrl' => '/exercises',
            ]);
        } catch (Throwable $e) {
            $this->renderer->render('exercises/create-exercise', [
                ...$this->service->exerciseFormData(),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => ['Could not update this exercise. Check the form values and try again.'],
                'formAction' => '/exercises/' . (int) $id . '/update',
                'heading' => 'Edit exercise',
                'intro' => 'Update the exercise name, muscle groups, and partial set credit for each group.',
                'submitLabel' => 'Update exercise',
                'cancelUrl' => '/exercises',
            ]);
        }
    }



    public function recentLogs(Request $request, string $id): void {
        $excludeLogId = $request->input('exclude_log_id');
        $excludeLogId = is_numeric($excludeLogId) && (int) $excludeLogId > 0 ? (int) $excludeLogId : null;

        Response::json([
            'logs' => $this->service->recentLogsForExercise((int) $id, $excludeLogId),
        ]);
    }

    public function createLog(Request $request): void {
        $this->renderer->render('exercises/log-exercise', [
            ...$this->service->logFormData(),
            'csrf' => $this->csrf,
            'old' => [],
            'errors' => [],
        ]);
    }

    public function storeLog(Request $request): void {
        $this->csrf->requireValid($request);

        try {
            $this->service->logExercise($request->post);
            $this->flash->success('Exercise logged.');
            Response::redirect('/exercise-log');
        } catch (ValidationException $e) {
            $this->renderer->render('exercises/log-exercise', [
                ...$this->service->logFormData(),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => $e->errors,
            ]);
        } catch (Throwable $e) {
            $this->renderer->render('exercises/log-exercise', [
                ...$this->service->logFormData(),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => ['Could not save this log. Check the form values and try again.'],
            ]);
        }
    }

    public function logs(Request $request): void {
        $groupBy = (string) $request->input('group', 'day');
        $displayMode = $this->service->displayMode((string) $request->input('view', 'compact'));
        $page = max(0, (int) $request->input('page', 0));
        $logPage = $this->service->logPage($groupBy, $page);

        $this->renderer->render('exercises/view-exercise-log', [
            ...$logPage,
            'displayMode' => $displayMode,
            'csrf' => $this->csrf,
        ]);
    }

    public function reorderLogs(Request $request): void {
        $this->csrf->requireValid($request);

        try {
            $this->service->reorderExerciseLogs($request->post['log_ids'] ?? null);
            Response::json(['ok' => true]);
        } catch (ValidationException $e) {
            Response::json([
                'ok' => false,
                'error' => $e->errors[0] ?? 'The exercise log order is invalid.',
            ], 422);
        } catch (Throwable $e) {
            error_log('Could not reorder exercise logs: ' . $e->getMessage());
            Response::json([
                'ok' => false,
                'error' => 'Could not save the exercise log order.',
            ], 500);
        }
    }

    public function editLog(Request $request, string $id): void {
        $log = $this->service->logForEdit((int) $id);

        if ($log === null) {
            Response::abort();
        }

        $this->renderer->render('exercises/log-exercise', [
            ...$this->service->logFormData(),
            'csrf' => $this->csrf,
            'old' => $log,
            'errors' => [],
            'formAction' => '/exercise-log/' . (int) $id . '/update',
            'heading' => 'Edit exercise log',
            'intro' => 'Update the exercise, time, sets, reps, weight, RPE, goal-counting, or note for this log entry.',
            'submitLabel' => 'Update log',
            'recentLogExcludeId' => (int) $id,
        ]);
    }

    public function updateLog(Request $request, string $id): void {
        $this->csrf->requireValid($request);

        try {
            $this->service->updateExerciseLog((int) $id, $request->post);
            $this->flash->success('Exercise log updated.');
            Response::redirect('/exercise-log');
        } catch (ValidationException $e) {
            $this->renderer->render('exercises/log-exercise', [
                ...$this->service->logFormData(),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => $e->errors,
                'formAction' => '/exercise-log/' . (int) $id . '/update',
                'heading' => 'Edit exercise log',
                'intro' => 'Update the exercise, time, sets, reps, weight, RPE, goal-counting, or note for this log entry.',
                'submitLabel' => 'Update log',
                'recentLogExcludeId' => (int) $id,
            ]);
        } catch (Throwable $e) {
            $this->renderer->render('exercises/log-exercise', [
                ...$this->service->logFormData(),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => ['Could not update this log. Check the form values and try again.'],
                'formAction' => '/exercise-log/' . (int) $id . '/update',
                'heading' => 'Edit exercise log',
                'intro' => 'Update the exercise, time, sets, reps, weight, RPE, goal-counting, or note for this log entry.',
                'submitLabel' => 'Update log',
                'recentLogExcludeId' => (int) $id,
            ]);
        }
    }

    public function deleteLog(Request $request, string $id): void {
        $this->csrf->requireValid($request);
        $this->service->deleteExerciseLog((int) $id);
        $this->flash->success('Exercise log deleted.');
        Response::redirect('/exercise-log');
    }
}
