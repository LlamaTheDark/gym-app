<?php

declare(strict_types=1);

namespace App\Dashboard;

use App\Shared\Support\ValidationException;

final class DashboardService {
    /** @var string[] */
    private const ALLOWED_TYPES = ['goal', 'muscle_group', 'muscle_group_category'];

    public function __construct(private DashboardPinRepository $pins) {}

    public function pin(string $type, mixed $id): void {
        [$type, $id] = $this->validatePinnable($type, $id);

        if (!$this->pins->pinnableExists($type, $id)) {
            throw new ValidationException(['The item you tried to pin was not found.']);
        }

        $this->pins->pin($type, $id);
    }

    public function unpin(string $type, mixed $id): void {
        [$type, $id] = $this->validatePinnable($type, $id);
        $this->pins->unpin($type, $id);
    }

    /** @return array{goals: array<int, array<string, mixed>>, muscleGroups: array<int, array<string, mixed>>, categories: array<int, array<string, mixed>>} */
    public function dashboard(): array {
        return [
            'goals' => array_map(fn (array $goal): array => $this->withGoalComputedFields($goal), $this->pins->pinnedGoals()),
            'muscleGroups' => array_map(fn (array $group): array => $this->withMuscleGroupComputedFields($group), $this->pins->pinnedMuscleGroups()),
            'categories' => array_map(fn (array $category): array => $this->withCategoryComputedFields($category), $this->pins->pinnedMuscleGroupCategories()),
        ];
    }

    /** @return array{0: string, 1: int} */
    private function validatePinnable(string $type, mixed $id): array {
        if (!in_array($type, self::ALLOWED_TYPES, true)) {
            throw new ValidationException(['Choose a valid item type to pin.']);
        }

        $id = (int) $id;
        if ($id <= 0) {
            throw new ValidationException(['Choose a valid item to pin.']);
        }

        return [$type, $id];
    }

    /** @param array<string, mixed> $goal */
    private function withGoalComputedFields(array $goal): array {
        $current = $goal['current_value'] === null ? 0.0 : (float) $goal['current_value'];
        $target = (float) $goal['goal_value'];

        $goal['current_value'] = $current;
        $goal['goal_value'] = $target;
        $goal['current_value_display'] = $this->formatNumber($current);
        $goal['goal_value_display'] = $this->formatNumber($target);
        $goal['percent'] = $target > 0 ? min(100, (int) round(($current / $target) * 100)) : 0;
        $goal['status'] = $this->goalStatus($goal);
        return $goal;
    }

    /** @param array<string, mixed> $group */
    private function withMuscleGroupComputedFields(array $group): array {
        $goal = (int) $group['weekly_goal'];
        $completed = (float) $group['sets_completed'];
        $remaining = max(0, $goal - $completed);

        $group['category_entries'] = $this->decodeCategoryEntries((string) ($group['categories_json'] ?? '[]'));
        $group['category_names'] = array_map(fn (array $entry): string => $entry['name'], $group['category_entries']);
        $group['sets_completed'] = $completed;
        $group['sets_completed_display'] = $this->formatNumber($completed);
        $group['sets_remaining'] = $remaining;
        $group['sets_remaining_display'] = $this->formatNumber($remaining);
        $group['percent'] = $goal > 0 ? min(100, (int) round(($completed / $goal) * 100)) : 0;
        $group['is_complete'] = $goal > 0 && $completed >= $goal;
        return $group;
    }

    /** @param array<string, mixed> $category */
    private function withCategoryComputedFields(array $category): array {
        $goal = (int) $category['weekly_goal'];
        $completed = (float) $category['sets_completed'];

        $category['sets_completed'] = $completed;
        $category['sets_completed_display'] = $this->formatNumber($completed);
        $category['percent'] = $goal > 0 ? min(100, (int) round(($completed / $goal) * 100)) : 0;
        return $category;
    }

    /** @param array<string, mixed> $goal */
    private function goalStatus(array $goal): string {
        if ($goal['archived_at'] !== null) {
            return 'archived';
        }

        if ($goal['retired_at'] !== null) {
            return 'retired';
        }

        return 'active';
    }

    private function formatNumber(float $value): string {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    /** @return array<int, array{id: int, name: string}> */
    private function decodeCategoryEntries(string $json): array {
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $entries = [];
        foreach ($decoded as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $id = (int) ($entry['id'] ?? 0);
            $name = trim((string) ($entry['name'] ?? ''));
            if ($id <= 0 || $name === '') {
                continue;
            }

            $entries[] = ['id' => $id, 'name' => $name];
        }

        return $entries;
    }
}
