<?php

declare(strict_types=1);

namespace App\WorkoutPlan;

use App\Exercise\ExerciseRepository;
use App\Shared\Support\ValidationException;
use DateTimeImmutable;
use DateTimeZone;

final class WorkoutPlanService {
    private const APP_TIMEZONE = 'America/Denver';

    public function __construct(
        private WorkoutPlanRepository $plans,
        private ExerciseRepository $exercises,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function all(): array {
        return $this->plans->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function exercises(): array {
        return $this->exercises->all();
    }

    /** @return ?array<string, mixed> */
    public function find(int $id): ?array {
        return $this->plans->find($id);
    }

    /** @return array<string, mixed> */
    public function requirePlan(int $id): array {
        $plan = $this->find($id);
        if ($plan === null) {
            throw new ValidationException(['Workout plan not found.']);
        }
        return $plan;
    }

    /** @param array<string, mixed> $input */
    public function create(array $input): int {
        [$name, $items] = $this->validatedPlanInput($input);
        return $this->plans->create($name, $items);
    }

    /** @param array<string, mixed> $input */
    public function update(int $id, array $input): void {
        $this->requirePlan($id);
        [$name, $items] = $this->validatedPlanInput($input);
        if (!$this->plans->update($id, $name, $items)) {
            throw new ValidationException(['Workout plan not found.']);
        }
    }

    public function delete(int $id): void {
        $this->requirePlan($id);
        $this->plans->delete($id);
    }

    /** @param array<string, mixed> $input */
    public function createFromLogDay(array $input): int {
        $date = trim((string) ($input['exercise_day'] ?? ''));
        if (!$this->validDate($date)) {
            throw new ValidationException(['Choose a valid logged workout date.']);
        }

        $logs = $this->plans->logsForDay($date);
        if ($logs === []) {
            throw new ValidationException(['No exercise logs were found on that date.']);
        }

        $items = array_map(static fn (array $log): array => [
            'exercise_id' => (string) $log['exercise_id'],
            'sets' => (string) $log['sets'],
            'reps' => (string) $log['reps'],
        ], $logs);

        return $this->create([
            'name' => $input['name'] ?? '',
            'items' => $items,
        ]);
    }

    /** @return array<string, mixed> */
    public function detail(int $id): array {
        $plan = $this->requirePlan($id);
        return [
            'plan' => $plan,
            'categoryProjections' => array_map(
                fn (array $row): array => $this->formatProjection($row),
                $this->plans->pinnedCategoryProjection($id),
            ),
        ];
    }

    /** @param array<string, mixed> $input */
    public function enact(int $id, array $input): void {
        $this->requirePlan($id);
        $exerciseTime = $this->validatedExerciseTime($input['exercise_time'] ?? null);
        $rawItems = $input['items'] ?? null;
        $errors = [];
        $items = [];

        if (!is_array($rawItems) || $rawItems === []) {
            $errors[] = 'The workout plan has no exercises to log.';
        } else {
            foreach ($rawItems as $rawItem) {
                if (!is_array($rawItem)) {
                    $errors[] = 'The workout entries are invalid.';
                    continue;
                }

                $itemId = (int) ($rawItem['id'] ?? 0);
                $sets = (int) ($rawItem['sets'] ?? 0);
                $reps = (int) ($rawItem['reps'] ?? 0);
                if ($itemId <= 0) {
                    $errors[] = 'The workout entries are invalid.';
                }
                if ($sets < 1) {
                    $errors[] = 'Sets must be at least 1 for every exercise.';
                }
                if ($reps < 1) {
                    $errors[] = 'Reps must be at least 1 for every exercise.';
                }
                $items[] = ['id' => $itemId, 'sets' => $sets, 'reps' => $reps];
            }
        }

        if ($errors !== []) {
            throw new ValidationException(array_values(array_unique($errors)));
        }
        if (!$this->plans->enact($id, $exerciseTime, $items)) {
            throw new ValidationException(['The workout plan changed. Refresh and review it before logging.']);
        }
    }

    /** @param array<string, mixed> $input @return array{0:string, 1:array<int, array{exercise_id:int, sets:int, reps:int, position:int}>} */
    private function validatedPlanInput(array $input): array {
        $name = trim((string) ($input['name'] ?? ''));
        $rawItems = $input['items'] ?? null;
        $errors = [];

        if ($name === '') {
            $errors[] = 'Plan name is required.';
        } elseif (strlen($name) > 255) {
            $errors[] = 'Plan name must be 255 characters or fewer.';
        }
        if (!is_array($rawItems) || $rawItems === []) {
            $errors[] = 'Add at least one exercise.';
            $rawItems = [];
        }

        $items = [];
        foreach ($rawItems as $rawItem) {
            if (!is_array($rawItem)) {
                $errors[] = 'Workout plan exercises are invalid.';
                continue;
            }

            $exerciseId = (int) ($rawItem['exercise_id'] ?? 0);
            $sets = (int) ($rawItem['sets'] ?? 0);
            $reps = (int) ($rawItem['reps'] ?? 0);
            if ($exerciseId <= 0 || !$this->exercises->exists($exerciseId)) {
                $errors[] = 'Choose a valid exercise for every row.';
            }
            if ($sets < 1) {
                $errors[] = 'Sets must be at least 1 for every exercise.';
            }
            if ($reps < 1) {
                $errors[] = 'Reps must be at least 1 for every exercise.';
            }
            $items[] = [
                'exercise_id' => $exerciseId,
                'sets' => $sets,
                'reps' => $reps,
                'position' => count($items) + 1,
            ];
        }

        if ($items === []) {
            $errors[] = 'Add at least one exercise.';
        }
        if ($errors !== []) {
            throw new ValidationException(array_values(array_unique($errors)));
        }
        return [$name, $items];
    }

    private function validatedExerciseTime(mixed $raw): string {
        $value = trim((string) $raw);
        if ($value === '') {
            throw new ValidationException(['Workout date and time are required.']);
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $value, $this->timezone());
        if ($date === false || $date->format('Y-m-d\\TH:i') !== $value) {
            throw new ValidationException(['Choose a valid workout date and time.']);
        }
        return $date->format('Y-m-d H:i:sP');
    }

    private function validDate(string $value): bool {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $this->timezone());
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    /** @param array<string, mixed> $row @return array<string, mixed> */
    private function formatProjection(array $row): array {
        $goal = (int) $row['weekly_goal'];
        $current = (float) $row['current_sets'];
        $projected = (float) $row['projected_sets'];
        return [
            ...$row,
            'current_sets' => $current,
            'projected_sets' => $projected,
            'current_sets_display' => $this->formatNumber($current),
            'projected_sets_display' => $this->formatNumber($projected),
            'added_sets_display' => $this->formatNumber(max(0, $projected - $current)),
            'current_percent' => $goal > 0 ? min(100, (int) round(($current / $goal) * 100)) : 0,
            'projected_percent' => $goal > 0 ? min(100, (int) round(($projected / $goal) * 100)) : 0,
        ];
    }

    private function formatNumber(float $value): string {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    private function timezone(): DateTimeZone {
        return new DateTimeZone(self::APP_TIMEZONE);
    }
}
