<?php

declare(strict_types=1);

namespace App\Goal;

use App\Exercise\ExerciseRepository;
use App\Shared\Support\ValidationException;
use App\Shared\Fitness\RpeOneRepMaxEstimator;
use DateTimeImmutable;
use DateTimeZone;

final class GoalService {
    private const APP_TIMEZONE = 'America/Denver';

    private RpeOneRepMaxEstimator $estimator;

    public function __construct(
        private GoalRepository $goals,
        private ExerciseRepository $exercises,
        ?RpeOneRepMaxEstimator $estimator = null,
    ) {
        $this->estimator = $estimator ?? new RpeOneRepMaxEstimator();
    }

    /** @return array{goals: array<int, array<string, mixed>>, status: string, sort: string} */
    public function listGoals(string $status = 'active', string $sort = 'updated'): array {
        $status = $this->normalizeStatus($status);
        $sort = $this->normalizeSort($sort);

        $goals = array_map(
            fn (array $goal): array => $this->withComputedFields($goal),
            $this->goals->allWithLatestProgress($status),
        );

        usort($goals, function (array $a, array $b) use ($sort): int {
            return match ($sort) {
                'name' => strcasecmp((string) $a['name'], (string) $b['name']),
                'progress' => ((int) $b['percent'] <=> (int) $a['percent']) ?: strcasecmp((string) $a['name'], (string) $b['name']),
                default => strcmp((string) ($b['last_logged_at'] ?? ''), (string) ($a['last_logged_at'] ?? '')) ?: strcasecmp((string) $a['name'], (string) $b['name']),
            };
        });

        return [
            'goals' => $goals,
            'status' => $status,
            'sort' => $sort,
        ];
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

        $this->validateGoalDetails($name, $goalValue, $exerciseId);

        if ($currentValue < 0) {
            throw new ValidationException(['Current value cannot be negative.']);
        }

        $goalId = $this->goals->create($name, $goalValue, $exerciseId);
        $this->goals->addProgressLog($goalId, $currentValue);
    }

    /** @return ?array<string, mixed> */
    public function findGoal(int $id): ?array {
        $goal = $this->goals->findWithLatestProgress($id);
        return $goal === null ? null : $this->withComputedFields($goal);
    }

    /** @param array<string, mixed> $input */
    public function updateDetails(int $id, array $input): void {
        $goal = $this->requireGoal($id);
        $this->requireActive($goal, 'Archived or retired goals cannot be edited.');

        $name = trim((string) ($input['name'] ?? ''));
        $goalValue = (float) ($input['goal_value'] ?? 0);
        $exerciseId = $this->optionalInt($input['exercise_id'] ?? null);

        $this->validateGoalDetails($name, $goalValue, $exerciseId);
        $this->goals->updateDetails($id, $name, $goalValue, $exerciseId);
    }


    /** @param array<string, mixed> $goal @return array<int, array<string, mixed>> */
    public function recentEstimateOptionsForGoal(array $goal): array {
        $exerciseId = $goal['exercise_id'] === null ? null : (int) $goal['exercise_id'];
        if ($exerciseId === null) {
            return [];
        }

        $options = [];
        foreach ($this->exercises->recentEstimatableLogsForExercise($exerciseId, $this->estimator->supportedRpes(), 5) as $log) {
            $weight = (float) $log['weight'];
            $reps = (int) $log['reps'];
            $rpe = (float) $log['rpe'];

            if (!$this->estimator->canEstimate($weight, $reps, $rpe)) {
                continue;
            }

            $estimated = $this->estimator->estimate($weight, $reps, $rpe);

            $options[] = [
                ...$log,
                'display_date' => $this->localDate((string) $log['exercise_time'])->format('M j'),
                'display_time' => $this->localDate((string) $log['exercise_time'])->format('g:i A'),
                'display_weight' => $this->formatNumber($weight),
                'display_rpe' => $this->formatNumber($rpe),
                'estimated_one_rep_max' => $estimated,
                'rounded_one_rep_max' => $this->estimator->roundToNearestFive($estimated),
            ];
        }

        return $options;
    }

    public function updateProgress(int $id, mixed $newValue): void {
        $goal = $this->requireGoal($id);
        $this->requireActive($goal, 'Archived or retired goals cannot receive new progress logs.');

        if (trim((string) $newValue) === '') {
            throw new ValidationException(['New progress value is required.']);
        }

        $value = (float) $newValue;
        if ($value < 0) {
            throw new ValidationException(['New progress value cannot be negative.']);
        }

        $this->goals->addProgressLog($id, $value);
    }

    public function archiveGoal(int $id): void {
        $goal = $this->requireGoal($id);
        $this->requireActive($goal, 'Only active goals can be archived.');
        $this->goals->archive($id);
    }

    public function unarchiveGoal(int $id): void {
        $goal = $this->requireGoal($id);
        if (!$this->isArchived($goal)) {
            throw new ValidationException(['Only archived goals can be unarchived.']);
        }
        $this->goals->unarchive($id);
    }

    public function retireGoal(int $id): void {
        $goal = $this->requireGoal($id);
        $this->requireActive($goal, 'Only active goals can be retired.');

        if ((int) $goal['percent'] < 100) {
            throw new ValidationException(['Only goals at 100% can be retired.']);
        }

        $this->goals->retire($id);
    }

    public function unretireGoal(int $id): void {
        $goal = $this->requireGoal($id);
        if (!$this->isRetired($goal)) {
            throw new ValidationException(['Only retired goals can be unretired.']);
        }
        $this->goals->unretire($id);
    }

    public function deleteGoal(int $id): void {
        $this->requireGoal($id);
        $this->goals->delete($id);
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

    /** @return array<string, mixed> */
    private function requireGoal(int $id): array {
        $goal = $this->findGoal($id);
        if ($goal === null) {
            throw new ValidationException(['Goal not found.']);
        }

        return $goal;
    }

    /** @param array<string, mixed> $goal */
    private function requireActive(array $goal, string $message): void {
        if (!$this->isActive($goal)) {
            throw new ValidationException([$message]);
        }
    }

    /** @param array<string, mixed> $goal */
    private function isActive(array $goal): bool {
        return $goal['archived_at'] === null && $goal['retired_at'] === null;
    }

    /** @param array<string, mixed> $goal */
    private function isArchived(array $goal): bool {
        return $goal['archived_at'] !== null;
    }

    /** @param array<string, mixed> $goal */
    private function isRetired(array $goal): bool {
        return $goal['retired_at'] !== null;
    }

    /** @param ?array<string, mixed> $goal */
    private function statusFor(?array $goal): string {
        if ($goal === null) {
            return 'active';
        }

        if ($this->isArchived($goal)) {
            return 'archived';
        }

        if ($this->isRetired($goal)) {
            return 'retired';
        }

        return 'active';
    }

    /** @param array<string, mixed> $goal */
    private function withComputedFields(array $goal): array {
        $current = $goal['current_value'] === null ? 0.0 : (float) $goal['current_value'];
        $target = (float) $goal['goal_value'];
        $goal['percent'] = $target > 0 ? min(100, (int) round(($current / $target) * 100)) : 0;
        $goal['status'] = $this->statusFor($goal);
        $goal['is_active'] = $this->isActive($goal);
        $goal['is_archived'] = $this->isArchived($goal);
        $goal['is_retired'] = $this->isRetired($goal);
        return $goal;
    }

    private function validateGoalDetails(string $name, float $goalValue, ?int $exerciseId): void {
        $errors = [];
        if ($name === '') {
            $errors[] = 'Goal name is required.';
        }
        if ($goalValue <= 0) {
            $errors[] = 'Goal value must be greater than 0.';
        }
        if ($exerciseId !== null && !$this->exercises->exists($exerciseId)) {
            $errors[] = 'Choose a valid linked exercise or leave it blank.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }
    }


    private function localDate(string $value): DateTimeImmutable {
        return (new DateTimeImmutable($value))->setTimezone($this->timezone());
    }

    private function timezone(): DateTimeZone {
        return new DateTimeZone(self::APP_TIMEZONE);
    }

    private function formatNumber(float $value): string {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    private function normalizeStatus(string $status): string {
        return in_array($status, ['active', 'archived', 'retired', 'all'], true) ? $status : 'active';
    }

    private function normalizeSort(string $sort): string {
        return in_array($sort, ['updated', 'name', 'progress'], true) ? $sort : 'updated';
    }

    private function optionalInt(mixed $raw): ?int {
        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }

        return (int) $raw;
    }
}
