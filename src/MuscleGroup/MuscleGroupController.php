<?php

declare(strict_types=1);

namespace App\MuscleGroup;

use App\Auth\AuthSession;
use App\Dashboard\DashboardPinRepository;
use App\Shared\Database\Database;
use App\Shared\Http\Csrf;
use App\Shared\Http\Flash;
use App\Shared\Http\Request;
use App\Shared\Http\Response;
use App\Shared\Support\ValidationException;
use App\Shared\View\Renderer;

final class MuscleGroupController {
    private Renderer $renderer;
    private MuscleGroupService $service;
    private MuscleGroupCategoryRepository $categories;
    private DashboardPinRepository $pins;
    private Csrf $csrf;
    private Flash $flash;

    public function __construct() {
        $pdo = Database::pdo();
        $userId = (new AuthSession())->requireUserId();

        $this->renderer = new Renderer();
        $this->service = new MuscleGroupService(
            new MuscleGroupRepository($pdo, $userId),
        );
        $this->categories = new MuscleGroupCategoryRepository($pdo, $userId);
        $this->pins = new DashboardPinRepository($pdo, $userId);
        $this->csrf = Csrf::make();
        $this->flash = new Flash();
    }

    public function progress(Request $request): void {
        $groupMode = $request->input('group', 'none') === 'category' ? 'category' : 'none';
        $viewMode = $request->input('view', 'compact') === 'cards' ? 'cards' : 'compact';
        $selectedCategoryId = $groupMode === 'category' ? $this->selectedCategoryId($request) : null;
        $selectedCategory = $selectedCategoryId === null ? null : $this->categories->find($selectedCategoryId);

        if ($selectedCategory === null) {
            $selectedCategoryId = null;
        }

        $progress = $this->service->weeklyProgress();

        $this->renderer->render('musclegroups/view-muscle-group-progress', [
            'progress' => $progress,
            'groupedProgress' => $groupMode === 'category'
                ? $this->service->groupProgressByCategory(
                    $progress,
                    $selectedCategoryId,
                    $selectedCategory === null ? null : (string) $selectedCategory['name'],
                )
                : [],
            'groupMode' => $groupMode,
            'viewMode' => $viewMode,
            'selectedCategoryId' => $selectedCategoryId,
            'selectedCategory' => $selectedCategory,
            'pinnedMuscleGroupIds' => $this->pins->pinnedIds('muscle_group'),
            'csrf' => $this->csrf,
            'muscleGroups' => $this->service->all(),
        ]);
    }

    private function selectedCategoryId(Request $request): ?int {
        $id = (int) $request->input('category', 0);
        return $id > 0 ? $id : null;
    }

    public function create(Request $request): void {
        $this->renderer->render('musclegroups/create-muscle-group', [
            'csrf' => $this->csrf,
            'old' => [],
            'errors' => [],
        ]);
    }

    public function store(Request $request): void {
        $this->csrf->requireValid($request);

        try {
            $this->service->create($request->post);
            $this->flash->success('Muscle group created.');
            Response::redirect('/muscle-groups');
        } catch (ValidationException $e) {
            $this->renderer->render('musclegroups/create-muscle-group', [
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => $e->errors,
            ]);
        }
    }

    public function edit(Request $request, string $id): void {
        $muscleGroup = $this->service->find((int) $id);
        if ($muscleGroup === null) {
            Response::abort(404, 'Muscle group not found');
        }

        $this->renderer->render('musclegroups/update-muscle-group', [
            'muscleGroup' => $muscleGroup,
            'csrf' => $this->csrf,
            'old' => [],
            'errors' => [],
        ]);
    }

    public function update(Request $request, string $id): void {
        $this->csrf->requireValid($request);
        $muscleGroup = $this->service->find((int) $id);
        if ($muscleGroup === null) {
            Response::abort(404, 'Muscle group not found');
        }

        try {
            $this->service->update((int) $id, $request->post);
            $this->flash->success('Muscle group updated.');
            Response::redirect('/muscle-groups');
        } catch (ValidationException $e) {
            $this->renderer->render('musclegroups/update-muscle-group', [
                'muscleGroup' => $muscleGroup,
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => $e->errors,
            ]);
        }
    }
}
