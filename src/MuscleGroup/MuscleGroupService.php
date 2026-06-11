<?php

declare(strict_types=1);

namespace App\MuscleGroup;

use App\Shared\Support\ValidationException;

final class MuscleGroupService {
    public function __construct(private MuscleGroupRepository $muscleGroups) {}

    /** @return array<int, array<string, mixed>> */
    public function all(): array {
        return $this->muscleGroups->all();
    }

    /** @return ?array<string, mixed> */
    public function find(int $id): ?array {
        return $this->muscleGroups->find($id);
    }

    /** @param array<string, mixed> $input */
    public function create(array $input): void {
        [$name, $weeklyGoal] = $this->validate($input);
        $this->muscleGroups->create($name, $weeklyGoal);
    }

    /** @param array<string, mixed> $input */
    public function update(int $id, array $input): void {
        if ($this->muscleGroups->find($id) === null) {
            throw new ValidationException(['Muscle group not found.']);
        }

        [$name, $weeklyGoal] = $this->validate($input);
        $this->muscleGroups->update($id, $name, $weeklyGoal);
    }

    /** @return array<int, array<string, mixed>> */
    public function weeklyProgress(): array {
        return array_map(function (array $row): array {
            $goal = (int) $row['weekly_goal'];
            $completed = (float) $row['sets_completed'];
            $remaining = max(0, $goal - $completed);
            $percent = $goal > 0 ? min(100, (int) round(($completed / $goal) * 100)) : 0;

            $row['sets_completed'] = $completed;
            $row['sets_completed_display'] = $this->formatSets($completed);
            $row['sets_remaining'] = $remaining;
            $row['sets_remaining_display'] = $this->formatSets($remaining);
            $row['percent'] = $percent;
            $row['is_complete'] = $goal > 0 && $completed >= $goal;
            return $row;
        }, $this->muscleGroups->weeklyProgress());
    }

    private function formatSets(float $sets): string {
        return rtrim(rtrim(number_format($sets, 2, '.', ''), '0'), '.');
    }

    /** @param array<string, mixed> $input @return array{0: string, 1: int} */
    private function validate(array $input): array {
        $name = trim((string) ($input['name'] ?? ''));
        $weeklyGoal = (int) ($input['weekly_goal'] ?? 0);

        $errors = [];
        if ($name === '') {
            $errors[] = 'Muscle group name is required.';
        }
        if ($weeklyGoal < 0) {
            $errors[] = 'Weekly goal cannot be negative.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [$name, $weeklyGoal];
    }
}
