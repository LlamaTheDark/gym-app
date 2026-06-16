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
use Throwable;

final class MuscleGroupCategoryController {
    private Renderer $renderer;
    private MuscleGroupCategoryService $service;
    private DashboardPinRepository $pins;
    private Csrf $csrf;
    private Flash $flash;

    public function __construct() {
        $pdo = Database::pdo();
        $userId = (new AuthSession())->requireUserId();

        $this->renderer = new Renderer();
        $this->service = new MuscleGroupCategoryService(
            new MuscleGroupCategoryRepository($pdo, $userId),
            new MuscleGroupRepository($pdo, $userId),
        );
        $this->pins = new DashboardPinRepository($pdo, $userId);
        $this->csrf = Csrf::make();
        $this->flash = new Flash();
    }

    public function index(Request $request): void {
        $this->renderer->render('musclegroups/view-muscle-group-categories', [
            'categories' => $this->service->all(),
            'pinnedCategoryIds' => $this->pins->pinnedIds('muscle_group_category'),
            'csrf' => $this->csrf,
        ]);
    }

    public function create(Request $request): void {
        $this->renderer->render('musclegroups/create-muscle-group-category', [
            ...$this->service->formData(),
            'csrf' => $this->csrf,
            'old' => [],
            'errors' => [],
        ]);
    }

    public function store(Request $request): void {
        $this->csrf->requireValid($request);

        try {
            $this->service->create($request->post);
            $this->flash->success('Muscle group category created.');
            Response::redirect('/muscle-groups/categories');
        } catch (ValidationException $e) {
            $this->renderer->render('musclegroups/create-muscle-group-category', [
                ...$this->service->formData(),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => $e->errors,
            ]);
        } catch (Throwable $e) {
            $this->renderer->render('musclegroups/create-muscle-group-category', [
                ...$this->service->formData(),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => ['Could not save this category. Check the form values and try again.'],
            ]);
        }
    }

    public function edit(Request $request, string $id): void {
        $category = $this->service->categoryForEdit((int) $id);
        if ($category === null) {
            Response::abort(404, 'Category not found');
        }

        $this->renderer->render('musclegroups/create-muscle-group-category', [
            ...$this->service->formData(),
            'csrf' => $this->csrf,
            'old' => $category,
            'errors' => [],
            'formAction' => '/muscle-groups/categories/' . (int) $id . '/update',
            'heading' => 'Edit category',
            'intro' => 'Update the category name or which muscle groups it contains.',
            'submitLabel' => 'Update category',
            'cancelUrl' => '/muscle-groups/categories',
        ]);
    }

    public function update(Request $request, string $id): void {
        $this->csrf->requireValid($request);

        try {
            $this->service->update((int) $id, $request->post);
            $this->flash->success('Muscle group category updated.');
            Response::redirect('/muscle-groups/categories');
        } catch (ValidationException $e) {
            $this->renderer->render('musclegroups/create-muscle-group-category', [
                ...$this->service->formData(),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => $e->errors,
                'formAction' => '/muscle-groups/categories/' . (int) $id . '/update',
                'heading' => 'Edit category',
                'intro' => 'Update the category name or which muscle groups it contains.',
                'submitLabel' => 'Update category',
                'cancelUrl' => '/muscle-groups/categories',
            ]);
        } catch (Throwable $e) {
            $this->renderer->render('musclegroups/create-muscle-group-category', [
                ...$this->service->formData(),
                'csrf' => $this->csrf,
                'old' => $request->post,
                'errors' => ['Could not update this category. Check the form values and try again.'],
                'formAction' => '/muscle-groups/categories/' . (int) $id . '/update',
                'heading' => 'Edit category',
                'intro' => 'Update the category name or which muscle groups it contains.',
                'submitLabel' => 'Update category',
                'cancelUrl' => '/muscle-groups/categories',
            ]);
        }
    }

    public function delete(Request $request, string $id): void {
        $this->csrf->requireValid($request);

        if ($this->service->find((int) $id) === null) {
            Response::abort(404, 'Category not found');
        }

        $this->service->delete((int) $id);
        $this->flash->success('Muscle group category deleted.');
        Response::redirect('/muscle-groups/categories');
    }
}
