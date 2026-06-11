<?php

declare(strict_types=1);

namespace App\Exercise;

use App\MuscleGroup\MuscleGroupRepository;
use App\Shared\Support\ValidationException;
use DateTimeImmutable;
use DateTimeZone;

final class ExerciseService {
    private const APP_TIMEZONE = 'America/Denver';

    public function __construct(
        private ExerciseRepository $exercises,
        private MuscleGroupRepository $muscleGroups,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function listExercises(): array {
        return $this->exercises->allWithMuscleGroups();
    }

    /** @return array{muscleGroups: array<int, array<string, mixed>>} */
    public function exerciseFormData(): array {
        return ['muscleGroups' => $this->muscleGroups->all()];
    }

    /** @param array<string, mixed> $input */
    public function createExercise(array $input): void {
        $name = trim((string) ($input['name'] ?? ''));
        $muscleGroupIds = $this->cleanIdList($input['muscle_group_ids'] ?? []);

        $errors = [];
        if ($name === '') {
            $errors[] = 'Exercise name is required.';
        }
        if ($muscleGroupIds === []) {
            $errors[] = 'Choose at least one muscle group.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        $exerciseId = $this->exercises->create($name);
        $this->exercises->syncMuscleGroups($exerciseId, $muscleGroupIds);
    }

    /** @return array{exercises: array<int, array<string, mixed>>} */
    public function logFormData(): array {
        return ['exercises' => $this->exercises->all()];
    }

    /** @param array<string, mixed> $input */
    public function logExercise(array $input): void {
        $this->exercises->addLog($this->validatedLogData($input));
    }

    /** @param array<string, mixed> $input */
    public function updateExerciseLog(int $id, array $input): void {
        if ($this->exercises->findLog($id) === null) {
            throw new ValidationException(['Exercise log entry not found.']);
        }

        $this->exercises->updateLog($id, $this->validatedLogData($input));
    }

    public function deleteExerciseLog(int $id): void {
        $this->exercises->deleteLog($id);
    }

    /** @return ?array<string, mixed> */
    public function logForEdit(int $id): ?array {
        $log = $this->exercises->findLog($id);

        if ($log === null) {
            return null;
        }

        $log['exercise_time'] = $this->formatLocalDatetimeInput((string) $log['exercise_time']);

        return $log;
    }

    /** @return array<string, array<int, array<string, mixed>>> */
    public function groupedLogs(string $groupBy): array {
        $allowed = ['day', 'week', 'month', 'all'];
        if (!in_array($groupBy, $allowed, true)) {
            $groupBy = 'week';
        }

        $groups = [];
        foreach ($this->exercises->logs() as $log) {
            $date = $this->localDate((string) $log['exercise_time']);
            $key = match ($groupBy) {
                'day' => $date->format('Y-m-d'),
                'month' => $date->format('F Y'),
                'all' => 'All exercise logs',
                default => 'Week of ' . $date->modify('monday this week')->format('Y-m-d'),
            };

            $groups[$key][] = $log;
        }

        return $groups;
    }

    public function displayMode(string $displayMode): string {
        return in_array($displayMode, ['full', 'compact'], true) ? $displayMode : 'full';
    }

    /** @param array<string, mixed> $input */
    private function validatedLogData(array $input): array {
        $exerciseId = (int) ($input['exercise_id'] ?? 0);
        $sets = (int) ($input['sets'] ?? 0);
        $reps = (int) ($input['reps'] ?? 0);
        $weight = $this->optionalFloat($input['weight'] ?? null);
        $rpe = $this->optionalInt($input['rpe'] ?? null);
        $note = trim((string) ($input['note'] ?? ''));
        $exerciseTime = trim((string) ($input['exercise_time'] ?? ''));

        $errors = [];
        if ($exerciseId <= 0 || !$this->exercises->exists($exerciseId)) {
            $errors[] = 'Choose a valid exercise.';
        }
        if ($sets < 1) {
            $errors[] = 'Sets must be at least 1.';
        }
        if ($reps < 1) {
            $errors[] = 'Reps must be at least 1.';
        }
        if ($weight !== null && $weight < 0) {
            $errors[] = 'Weight cannot be negative.';
        }
        if ($rpe !== null && ($rpe < 1 || $rpe > 10)) {
            $errors[] = 'RPE must be between 1 and 10.';
        }
        if (strlen($note) > 255) {
            $errors[] = 'Note must be 255 characters or fewer.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        if ($exerciseTime === '') {
            $exerciseTime = (new DateTimeImmutable('now', $this->timezone()))->format('Y-m-d H:i:sP');
        } else {
            $exerciseTime = (new DateTimeImmutable($exerciseTime, $this->timezone()))->format('Y-m-d H:i:sP');
        }

        return [
            'exercise_id' => $exerciseId,
            'exercise_time' => $exerciseTime,
            'sets' => $sets,
            'reps' => $reps,
            'weight' => $weight,
            'rpe' => $rpe,
            'note' => $note === '' ? null : $note,
        ];
    }

    private function localDate(string $value): DateTimeImmutable {
        return (new DateTimeImmutable($value))->setTimezone($this->timezone());
    }

    private function formatLocalDatetimeInput(string $value): string {
        return $this->localDate($value)->format('Y-m-d\TH:i');
    }

    private function timezone(): DateTimeZone {
        return new DateTimeZone(self::APP_TIMEZONE);
    }

    /** @param mixed $raw */
    private function optionalFloat(mixed $raw): ?float {
        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }

        return (float) $raw;
    }

    /** @param mixed $raw */
    private function optionalInt(mixed $raw): ?int {
        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }

        return (int) $raw;
    }

    /** @param mixed $raw */
    private function cleanIdList(mixed $raw): array {
        if (!is_array($raw)) {
            return [];
        }

        return array_values(array_filter(array_map('intval', $raw), fn (int $id): bool => $id > 0));
    }
}
