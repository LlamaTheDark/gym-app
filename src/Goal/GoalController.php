<?php

declare(strict_types=1);

namespace App\Goal;

use App\Auth\AuthSession;
use App\Dashboard\DashboardPinRepository;
use App\Exercise\ExerciseRepository;
use App\Shared\Database\Database;
use App\Shared\Http\Csrf;
use App\Shared\Http\Flash;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Support\ValidationException;
use App\Shared\View\Renderer;

final class GoalController {
    private Renderer $renderer;
    private GoalService $service;
    private DashboardPinRepository $pins;
    private Csrf $csrf;
    private Flash $flash;

    public function __construct() {
        $pdo = Database::pdo();
        $userId = (new AuthSession())->requireUserId();

        $this->renderer = new Renderer();
        $this->service = new GoalService(
            new GoalRepository($pdo, $userId),
            new ExerciseRepository($pdo, $userId),
        );
        $this->pins = new DashboardPinRepository($pdo, $userId);
        $this->csrf = Csrf::make();
        $this->flash = new Flash();
    }

    public function index(Request $request): void {
        $data = $this->service->listGoals(
            (string) $request->input('status', 'active'),
            (string) $request->input('sort', 'updated'),
        );

        $this->renderer->render('goals/view-goals', [
            ...$data,
            'pinnedGoalIds' => $this->pins->pinnedIds('goal'),
            'csrf' => $this->csrf,
        ]);
    }

    public function create(Request $request): void {
        $this->renderer->render('goals/create-goal', [
            ...$this->service->formData(),
            'csrf' => $this->csrf,
            'old' => [],
            'errors' => [],
        ]);
    }

    public function store(Request $request): void {
        $this->csrf->requireValid($request);

        try {
            $this->service->createGoal($request->post);
            $this->flash->success('Goal created.');
            Response::redirect('/goals');
        } catch (ValidationException $e) {
            $this->renderer->render('goals/create-goal', [
                ...$this->service->formData(),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => $e->errors,
            ]);
        }
    }

    public function editDetails(Request $request, string $id): void {
        $goal = $this->goalOr404((int) $id);
        if (!$goal['is_active']) {
            $this->flash->error('Archived or retired goals cannot be edited.');
            Response::redirect('/goals?status=' . urlencode((string) $goal['status']));
        }

        $this->renderer->render('goals/edit-goal', [
            ...$this->service->formData(),
            'goal' => $goal,
            'csrf' => $this->csrf,
            'old' => [],
            'errors' => [],
        ]);
    }

    public function updateDetails(Request $request, string $id): void {
        $this->csrf->requireValid($request);
        $goal = $this->goalOr404((int) $id);

        try {
            $this->service->updateDetails((int) $id, $request->post);
            $this->flash->success('Goal updated.');
            Response::redirect('/goals');
        } catch (ValidationException $e) {
            if (!$goal['is_active']) {
                $this->flash->error($e->errors[0] ?? 'Archived or retired goals cannot be edited.');
                Response::redirect('/goals?status=' . urlencode((string) $goal['status']));
            }

            $this->renderer->render('goals/edit-goal', [
                ...$this->service->formData(),
                'goal' => $goal,
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => $e->errors,
            ]);
        }
    }

    public function editProgress(Request $request, string $id): void {
        $goal = $this->goalOr404((int) $id);
        if (!$goal['is_active']) {
            $this->flash->error('Archived or retired goals cannot receive new progress logs.');
            Response::redirect('/goals?status=' . urlencode((string) $goal['status']));
        }

        $this->renderer->render('goals/update-goal', [
            'goal' => $goal,
            'recentEstimates' => $this->service->recentEstimateOptionsForGoal($goal),
            'csrf' => $this->csrf,
            'old' => [],
            'errors' => [],
        ]);
    }

    public function updateProgress(Request $request, string $id): void {
        $this->csrf->requireValid($request);
        $goal = $this->goalOr404((int) $id);

        try {
            $this->service->updateProgress((int) $id, $request->post['new_value'] ?? null);
            $this->flash->success('Goal progress updated.');
            Response::redirect('/goals');
        } catch (ValidationException $e) {
            if (!$goal['is_active']) {
                $this->flash->error($e->errors[0] ?? 'Archived or retired goals cannot receive new progress logs.');
                Response::redirect('/goals?status=' . urlencode((string) $goal['status']));
            }

            $this->renderer->render('goals/update-goal', [
                'goal' => $goal,
                'recentEstimates' => $this->service->recentEstimateOptionsForGoal($goal),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => $e->errors,
            ]);
        }
    }

    public function archive(Request $request, string $id): void {
        $this->runStatusAction($request, (int) $id, fn () => $this->service->archiveGoal((int) $id), 'Goal archived.');
    }

    public function unarchive(Request $request, string $id): void {
        $this->runStatusAction($request, (int) $id, fn () => $this->service->unarchiveGoal((int) $id), 'Goal restored.');
    }

    public function retire(Request $request, string $id): void {
        $this->runStatusAction($request, (int) $id, fn () => $this->service->retireGoal((int) $id), 'Goal retired.');
    }

    public function unretire(Request $request, string $id): void {
        $this->runStatusAction($request, (int) $id, fn () => $this->service->unretireGoal((int) $id), 'Goal restored.');
    }

    public function delete(Request $request, string $id): void {
        $this->runStatusAction($request, (int) $id, fn () => $this->service->deleteGoal((int) $id), 'Goal deleted.');
    }

    public function logs(Request $request): void {
        $groupBy = (string) $request->input('group', 'goal');

        $this->renderer->render('goals/goals-log', [
            'groupBy' => $groupBy,
            'groups' => $this->service->groupedLogs($groupBy),
        ]);
    }

    /** @return array<string, mixed> */
    private function goalOr404(int $id): array {
        $goal = $this->service->findGoal($id);
        if ($goal === null) {
            Response::abort(404, 'Goal not found');
        }

        return $goal;
    }

    private function runStatusAction(Request $request, int $id, callable $action, string $successMessage): void {
        $this->csrf->requireValid($request);

        try {
            $action();
            $this->flash->success($successMessage);
        } catch (ValidationException $e) {
            $this->flash->error($e->errors[0] ?? 'Goal action failed.');
        }

        $goal = $this->service->findGoal($id);
        $status = $goal['status'] ?? (string) $request->input('status', 'active');
        Response::redirect('/goals?status=' . urlencode((string) $status));
    }
}
