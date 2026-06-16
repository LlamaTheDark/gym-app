<?php

declare(strict_types=1);

namespace App\MuscleGroup;

use App\Shared\Support\ValidationException;

final class MuscleGroupCategoryService {
    public function __construct(
        private MuscleGroupCategoryRepository $categories,
        private MuscleGroupRepository $muscleGroups,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function all(): array {
        return $this->categories->allWithMuscleGroups();
    }

    /** @return array{muscleGroups: array<int, array<string, mixed>>} */
    public function formData(): array {
        return ['muscleGroups' => $this->muscleGroups->all()];
    }

    /** @return ?array<string, mixed> */
    public function find(int $id): ?array {
        return $this->categories->find($id);
    }

    /** @return ?array<string, mixed> */
    public function categoryForEdit(int $id): ?array {
        $category = $this->categories->find($id);

        if ($category === null) {
            return null;
        }

        return [
            ...$category,
            'muscle_group_ids' => array_map('strval', $this->categories->muscleGroupIds($id)),
        ];
    }

    /** @param array<string, mixed> $input */
    public function create(array $input): void {
        [$name, $muscleGroupIds] = $this->validate($input);
        $this->categories->create($name, $muscleGroupIds);
    }

    /** @param array<string, mixed> $input */
    public function update(int $id, array $input): void {
        if ($this->categories->find($id) === null) {
            throw new ValidationException(['Category not found.']);
        }

        [$name, $muscleGroupIds] = $this->validate($input, $id);
        $this->categories->update($id, $name, $muscleGroupIds);
    }

    public function delete(int $id): void {
        $this->categories->delete($id);
    }

    /** @param array<string, mixed> $input @return array{0: string, 1: int[]} */
    private function validate(array $input, ?int $ignoreId = null): array {
        $name = trim((string) ($input['name'] ?? ''));
        $selectedIds = $this->cleanIdList($input['muscle_group_ids'] ?? []);
        $validGroupIds = array_map(fn (array $group): int => (int) $group['id'], $this->muscleGroups->all());

        $errors = [];
        if ($name === '') {
            $errors[] = 'Category name is required.';
        }
        if (strlen($name) > 255) {
            $errors[] = 'Category name must be 255 characters or fewer.';
        }
        if ($name !== '' && $this->categories->nameExists($name, $ignoreId)) {
            $errors[] = 'You already have a muscle group category with that name.';
        }

        foreach ($selectedIds as $muscleGroupId) {
            if (!in_array($muscleGroupId, $validGroupIds, true)) {
                $errors[] = 'Choose valid muscle groups only.';
                break;
            }
        }

        if ($errors !== []) {
            throw new ValidationException(array_values(array_unique($errors)));
        }

        return [$name, $selectedIds];
    }

    /** @param mixed $raw @return int[] */
    private function cleanIdList(mixed $raw): array {
        if (!is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $raw), fn (int $id): bool => $id > 0)));
    }
}
