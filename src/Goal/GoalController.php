<?php

declare(strict_types=1);

namespace App\Goal;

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
    private Csrf $csrf;
    private Flash $flash;

    public function __construct() {
        $pdo = Database::pdo();

        $this->renderer = new Renderer();
        $this->service = new GoalService(
            new GoalRepository($pdo),
            new ExerciseRepository($pdo),
        );
        $this->csrf = Csrf::make();
        $this->flash = new Flash();
    }

    public function index(Request $request): void {
        $this->renderer->render('goals/view-goals', [
            'goals' => $this->service->listGoals(),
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

    public function edit(Request $request, string $id): void {
        $goal = $this->service->findGoal((int) $id);
        if ($goal === null) {
            Response::abort(404, 'Goal not found');
        }

        $this->renderer->render('goals/update-goal', [
            'goal' => $goal,
            'csrf' => $this->csrf,
            'old' => [],
            'errors' => [],
        ]);
    }

    public function update(Request $request, string $id): void {
        $this->csrf->requireValid($request);
        $goal = $this->service->findGoal((int) $id);
        if ($goal === null) {
            Response::abort(404, 'Goal not found');
        }

        try {
            $this->service->updateProgress((int) $id, $request->post['new_value'] ?? null);
            $this->flash->success('Goal progress updated.');
            Response::redirect('/goals');
        } catch (ValidationException $e) {
            $this->renderer->render('goals/update-goal', [
                'goal' => $goal,
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => $e->errors,
            ]);
        }
    }

    public function logs(Request $request): void {
        $groupBy = (string) $request->input('group', 'goal');

        $this->renderer->render('goals/goals-log', [
            'groupBy' => $groupBy,
            'groups' => $this->service->groupedLogs($groupBy),
        ]);
    }
}
