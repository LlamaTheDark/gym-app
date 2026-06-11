<?php

declare(strict_types=1);

namespace App\Goal;

use App\Exercise\ExerciseRepository;
use App\Shared\Support\ValidationException;
use DateTimeImmutable;

final class GoalService {
    public function __construct(
        private GoalRepository $goals,
        private ExerciseRepository $exercises,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function listGoals(): array {
        return array_map(function (array $goal): array {
            $current = $goal['current_value'] === null ? 0.0 : (float) $goal['current_value'];
            $target = (float) $goal['goal_value'];
            $goal['percent'] = $target > 0 ? min(100, (int) round(($current / $target) * 100)) : 0;
            return $goal;
        }, $this->goals->allWithLatestProgress());
    }

    /** @return array{exercises: array<int, array<string, mixed>>} */
    public function formData(): array {
        return ['exercises' => $this->exercises->all()];
    }

    /** @param array<string, mixed> $input */
    public function createGoal(array $input): void {
        $name = trim((string) ($input['name'] ?? ''));
        $goalValue = (float) ($input['goal_value'] ?? 0);
        $currentValue = (float) ($input['current_value'] ?? 0);
        $exerciseId = $this->optionalInt($input['exercise_id'] ?? null);

        $errors = [];
        if ($name === '') {
            $errors[] = 'Goal name is required.';
        }
        if ($goalValue <= 0) {
            $errors[] = 'Goal value must be greater than 0.';
        }
        if ($currentValue < 0) {
            $errors[] = 'Current value cannot be negative.';
        }
        if ($exerciseId !== null && !$this->exercises->exists($exerciseId)) {
            $errors[] = 'Choose a valid linked exercise or leave it blank.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $goalId = $this->goals->create($name, $goalValue, $exerciseId);
        $this->goals->addProgressLog($goalId, $currentValue);
    }

    /** @return ?array<string, mixed> */
    public function findGoal(int $id): ?array {
        return $this->goals->findWithLatestProgress($id);
    }

    public function updateProgress(int $id, mixed $newValue): void {
        if ($this->goals->findWithLatestProgress($id) === null) {
            throw new ValidationException(['Goal not found.']);
        }

        if (trim((string) $newValue) === '') {
            throw new ValidationException(['New progress value is required.']);
        }

        $value = (float) $newValue;
        if ($value < 0) {
            throw new ValidationException(['New progress value cannot be negative.']);
        }

        $this->goals->addProgressLog($id, $value);
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    public function groupedLogs(string $groupBy): array {
        $allowed = ['goal', 'day', 'week', 'month', 'all'];
        if (!in_array($groupBy, $allowed, true)) {
            $groupBy = 'goal';
        }

        $groups = [];
        foreach ($this->goals->logs() as $log) {
            $date = new DateTimeImmutable((string) $log['date_logged']);
            $key = match ($groupBy) {
                'day' => $date->format('Y-m-d'),
                'week' => 'Week of ' . $date->modify('monday this week')->format('Y-m-d'),
                'month' => $date->format('F Y'),
                'all' => 'All goal updates',
                default => (string) $log['goal_name'],
            };

            $groups[$key][] = $log;
        }

        return $groups;
    }

    private function optionalInt(mixed $raw): ?int {
        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }

        return (int) $raw;
    }
}
