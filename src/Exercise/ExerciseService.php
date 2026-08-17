<?php

declare(strict_types=1);

namespace App\Exercise;

use App\MuscleGroup\MuscleGroupCategoryRepository;
use App\MuscleGroup\MuscleGroupRepository;
use App\Shared\Support\ValidationException;
use DateTimeImmutable;
use DateTimeZone;

final class ExerciseService {
    private const APP_TIMEZONE = 'America/Denver';
    private const DEFAULT_SET_CREDIT = '1';

    public function __construct(
        private ExerciseRepository $exercises,
        private MuscleGroupRepository $muscleGroups,
        private MuscleGroupCategoryRepository $categories,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function listExercises(): array {
        return $this->exerciseIndexData([])['exercises'];
    }

    /** @param array<string, mixed> $query @return array<string, mixed> */
    public function exerciseIndexData(array $query): array {
        $groupMode = $this->exerciseGroupMode((string) ($query['group'] ?? 'none'));
        $muscleGroups = $this->muscleGroups->all();
        $categories = $this->categories->allWithMuscleGroups();
        $selectedMuscleGroupId = $this->validSelectedId($query['muscle_group'] ?? null, $muscleGroups);
        $selectedCategoryId = $this->validSelectedId($query['category'] ?? null, $categories);
        $exercises = array_map(
            fn (array $exercise): array => $this->formatExerciseIndexRow($exercise),
            $this->exercises->allWithMuscleGroups($selectedMuscleGroupId, $selectedCategoryId),
        );

        return [
            'exercises' => $exercises,
            'groupedExercises' => $this->groupExercisesForIndex($exercises, $groupMode, $selectedMuscleGroupId, $selectedCategoryId),
            'groupMode' => $groupMode,
            'selectedMuscleGroupId' => $selectedMuscleGroupId,
            'selectedCategoryId' => $selectedCategoryId,
            'selectedMuscleGroup' => $this->findOption($muscleGroups, $selectedMuscleGroupId),
            'selectedCategory' => $this->findOption($categories, $selectedCategoryId),
            'muscleGroups' => $muscleGroups,
            'categories' => $categories,
        ];
    }


    private function exerciseGroupMode(string $groupMode): string {
        return in_array($groupMode, ['none', 'muscle_group', 'category'], true) ? $groupMode : 'none';
    }

    /** @param array<int, array<string, mixed>> $options */
    private function validSelectedId(mixed $raw, array $options): ?int {
        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }

        $id = (int) $raw;
        if ($id <= 0) {
            return null;
        }

        foreach ($options as $option) {
            if ((int) $option['id'] === $id) {
                return $id;
            }
        }

        return null;
    }

    /** @param array<int, array<string, mixed>> $options @return ?array<string, mixed> */
    private function findOption(array $options, ?int $id): ?array {
        if ($id === null) {
            return null;
        }

        foreach ($options as $option) {
            if ((int) $option['id'] === $id) {
                return $option;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $exercise @return array<string, mixed> */
    private function formatExerciseIndexRow(array $exercise): array {
        $muscleGroups = $this->decodeJsonArray($exercise['muscle_groups_json'] ?? '[]');
        $categories = $this->decodeJsonArray($exercise['categories_json'] ?? '[]');

        return [
            ...$exercise,
            'id' => (int) $exercise['id'],
            'name' => (string) $exercise['name'],
            'muscle_groups' => (string) ($exercise['muscle_groups'] ?? ''),
            'categories' => (string) ($exercise['categories'] ?? ''),
            'muscle_group_entries' => $muscleGroups,
            'category_entries' => $categories,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function decodeJsonArray(mixed $raw): array {
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? array_values(array_filter($decoded, 'is_array')) : [];
    }

    /** @param array<int, array<string, mixed>> $exercises @return array<int, array{id: ?int, name: string, exercises: array<int, array<string, mixed>>, is_uncategorized: bool}> */
    private function groupExercisesForIndex(array $exercises, string $groupMode, ?int $selectedMuscleGroupId, ?int $selectedCategoryId): array {
        if ($groupMode === 'none') {
            return [[
                'id' => null,
                'name' => 'All exercises',
                'exercises' => $exercises,
                'is_uncategorized' => false,
            ]];
        }

        $sections = [];
        $uncategorized = [];

        foreach ($exercises as $exercise) {
            $entries = $groupMode === 'muscle_group'
                ? ($exercise['muscle_group_entries'] ?? [])
                : ($exercise['category_entries'] ?? []);

            if (!is_array($entries) || $entries === []) {
                if ($groupMode === 'category') {
                    $uncategorized[] = $exercise;
                }
                continue;
            }

            foreach ($entries as $entry) {
                if (!is_array($entry) || !isset($entry['id'], $entry['name'])) {
                    continue;
                }

                $id = (int) $entry['id'];
                if ($groupMode === 'muscle_group' && $selectedMuscleGroupId !== null && $id !== $selectedMuscleGroupId) {
                    continue;
                }
                if ($groupMode === 'category' && $selectedCategoryId !== null && $id !== $selectedCategoryId) {
                    continue;
                }

                if (!isset($sections[$id])) {
                    $sections[$id] = [
                        'id' => $id,
                        'name' => (string) $entry['name'],
                        'exercises' => [],
                        'is_uncategorized' => false,
                    ];
                }

                $sections[$id]['exercises'][] = $exercise;
            }
        }

        uasort($sections, fn (array $a, array $b): int => strcasecmp((string) $a['name'], (string) $b['name']));
        $groups = array_values($sections);

        if ($groupMode === 'category' && $selectedCategoryId === null && $uncategorized !== []) {
            $groups[] = [
                'id' => null,
                'name' => 'Uncategorized',
                'exercises' => $uncategorized,
                'is_uncategorized' => true,
            ];
        }

        return $groups;
    }

    /** @return array{muscleGroups: array<int, array<string, mixed>>} */
    public function exerciseFormData(): array {
        return ['muscleGroups' => $this->muscleGroups->all()];
    }

    /** @param array<string, mixed> $input */
    public function createExercise(array $input): void {
        [$name, $muscleGroupCredits] = $this->validatedExerciseData($input);

        $exerciseId = $this->exercises->create($name);
        $this->exercises->syncMuscleGroups($exerciseId, $muscleGroupCredits);
    }

    /** @param array<string, mixed> $input */
    public function updateExercise(int $id, array $input): void {
        if ($this->exercises->find($id) === null) {
            throw new ValidationException(['Exercise not found.']);
        }

        [$name, $muscleGroupCredits] = $this->validatedExerciseData($input);

        $this->exercises->update($id, $name);
        $this->exercises->syncMuscleGroups($id, $muscleGroupCredits);
    }

    /** @return ?array<string, mixed> */
    public function exerciseForEdit(int $id): ?array {
        $exercise = $this->exercises->find($id);

        if ($exercise === null) {
            return null;
        }

        $credits = $this->exercises->muscleGroupCredits($id);

        return [
            ...$exercise,
            'muscle_group_ids' => array_map('strval', array_keys($credits)),
            'set_credits' => $credits,
        ];
    }

    /** @return array{exercises: array<int, array<string, mixed>>} */
    public function logFormData(): array {
        return ['exercises' => $this->exercises->all()];
    }



    /** @return array<int, array<string, mixed>> */
    public function recentLogsForExercise(int $exerciseId, ?int $excludeLogId = null): array {
        if ($exerciseId <= 0 || !$this->exercises->exists($exerciseId)) {
            return [];
        }

        return array_map(
            fn (array $log): array => $this->formatRecentLog($log),
            $this->exercises->recentLogsForExercise($exerciseId, 3, $excludeLogId),
        );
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

    public function reorderExerciseLogs(mixed $rawLogIds): void {
        if (!is_array($rawLogIds) || count($rawLogIds) < 2) {
            throw new ValidationException(['Choose at least two exercise logs to reorder.']);
        }

        $logIds = [];
        foreach ($rawLogIds as $rawLogId) {
            if (!is_scalar($rawLogId) || !ctype_digit((string) $rawLogId) || (int) $rawLogId <= 0) {
                throw new ValidationException(['The exercise log order is invalid.']);
            }
            $logIds[] = (int) $rawLogId;
        }

        if (count(array_unique($logIds)) !== count($logIds) || !$this->exercises->reorderLogs($logIds)) {
            throw new ValidationException(['The exercise log order is invalid or out of date. Refresh and try again.']);
        }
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

    /** @return array{groupBy: string, groups: array<string, array<int, array<string, mixed>>>, page: int, hasNewer: bool, hasOlder: bool, rangeLabel: string} */
    public function logPage(string $groupBy, int $page): array {
        $page = min(2600, max(0, $page));
        $allowed = ['day', 'week', 'month', 'all'];
        if (!in_array($groupBy, $allowed, true)) {
            $groupBy = 'week';
        }

        $windowEnd = new DateTimeImmutable('monday next week', $this->timezone());
        if ($page > 0) {
            $windowEnd = $windowEnd->modify(sprintf('-%d weeks', $page * 2));
        }
        $windowStart = $windowEnd->modify('-2 weeks');
        $start = $windowStart->format('Y-m-d H:i:sP');
        $end = $windowEnd->format('Y-m-d H:i:sP');
        $logs = $this->exercises->logsBetween($start, $end);

        return [
            'groupBy' => $groupBy,
            'groups' => $this->groupLogs($logs, $groupBy),
            'page' => $page,
            'hasNewer' => $page > 0,
            'hasOlder' => $this->exercises->hasLogsBefore($start),
            'rangeLabel' => $windowStart->format('D, M j, Y') . ' – ' . $windowEnd->modify('-1 day')->format('D, M j, Y'),
        ];
    }

    /** @param array<int, array<string, mixed>> $logs @return array<string, array<int, array<string, mixed>>> */
    private function groupLogs(array $logs, string $groupBy): array {
        $groups = [];
        foreach ($logs as $log) {
            $date = $this->localDate((string) $log['exercise_time']);
            $key = match ($groupBy) {
                'day' => $date->format('D, M j, Y'),
                'month' => $date->format('F Y'),
                'all' => 'Exercise logs',
                default => 'Week of ' . $date->modify('monday this week')->format('D, M j, Y'),
            };

            $groups[$key][] = $log;
        }

        return $groups;
    }

    public function displayMode(string $displayMode): string {
        return in_array($displayMode, ['full', 'compact'], true) ? $displayMode : 'full';
    }

    /** @param array<string, mixed> $input @return array{0: string, 1: array<int, float>} */
    private function validatedExerciseData(array $input): array {
        $name = trim((string) ($input['name'] ?? ''));
        $selectedIds = $this->cleanIdList($input['muscle_group_ids'] ?? []);
        $creditInputs = $input['set_credits'] ?? [];
        $validGroupIds = array_map(fn (array $group): int => (int) $group['id'], $this->muscleGroups->all());

        $errors = [];
        if ($name === '') {
            $errors[] = 'Exercise name is required.';
        }
        if ($selectedIds === []) {
            $errors[] = 'Choose at least one muscle group.';
        }

        $credits = [];
        foreach ($selectedIds as $muscleGroupId) {
            if (!in_array($muscleGroupId, $validGroupIds, true)) {
                $errors[] = 'Choose valid muscle groups only.';
                continue;
            }

            $rawCredit = self::DEFAULT_SET_CREDIT;
            if (is_array($creditInputs) && array_key_exists((string) $muscleGroupId, $creditInputs)) {
                $rawCredit = (string) $creditInputs[(string) $muscleGroupId];
            } elseif (is_array($creditInputs) && array_key_exists($muscleGroupId, $creditInputs)) {
                $rawCredit = (string) $creditInputs[$muscleGroupId];
            }

            $credit = $this->parseSetCredit($rawCredit);
            if ($credit === null) {
                $errors[] = 'Set credits must be greater than 0 and no more than 1.';
                continue;
            }

            $credits[$muscleGroupId] = $credit;
        }

        if ($errors !== []) {
            throw new ValidationException(array_values(array_unique($errors)));
        }

        return [$name, $credits];
    }

    /** @param array<string, mixed> $input */
    private function validatedLogData(array $input): array {
        $exerciseId = (int) ($input['exercise_id'] ?? 0);
        $sets = (int) ($input['sets'] ?? 0);
        $reps = (int) ($input['reps'] ?? 0);
        $weight = $this->optionalFloat($input['weight'] ?? null);
        $rpe = $this->optionalFloat($input['rpe'] ?? null);
        $note = trim((string) ($input['note'] ?? ''));
        $exerciseTime = trim((string) ($input['exercise_time'] ?? ''));
        $countsTowardGoals = $this->booleanInput($input['counts_toward_goals'] ?? true);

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
        if ($rpe !== null && ($rpe < 1 || $rpe > 10 || fmod($rpe * 2, 1.0) !== 0.0)) {
            $errors[] = 'RPE must be between 1 and 10 in 0.5 increments.';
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
            'counts_toward_goals' => $countsTowardGoals ? 'true' : 'false',
        ];
    }



    /** @param array<string, mixed> $log @return array<string, mixed> */
    private function formatRecentLog(array $log): array {
        $date = $this->localDate((string) $log['exercise_time']);
        $weight = $this->formatOptionalDecimal($log['weight'] ?? null);
        $rpe = $this->formatOptionalDecimal($log['rpe'] ?? null);
        $sets = (string) $log['sets'];
        $reps = (string) $log['reps'];

        return [
            'id' => (int) $log['id'],
            'display_date' => $date->format('M j'),
            'display_time' => $date->format('g:i A'),
            'sets' => $sets,
            'reps' => $reps,
            'weight' => $weight ?? '',
            'rpe' => $rpe ?? '',
            'counts_toward_goals' => $this->databaseBool($log['counts_toward_goals'] ?? false),
            'display_work' => ($weight ?? 'No weight') . ' × ' . $reps . ' × ' . $sets . ' @ ' . ($rpe ?? '—'),
        ];
    }

    private function formatOptionalDecimal(mixed $value): ?string {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $formatted = rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
        return $formatted === '-0' ? '0' : $formatted;
    }

    private function databaseBool(mixed $value): bool {
        return in_array($value, [true, 1, '1', 'true', 't', 'yes', 'on'], true);
    }

    private function parseSetCredit(string $raw): ?float {
        $raw = trim($raw);
        if ($raw === '') {
            $raw = self::DEFAULT_SET_CREDIT;
        }

        if (!is_numeric($raw)) {
            return null;
        }

        $credit = round((float) $raw, 2);

        if ($credit <= 0 || $credit > 1) {
            return null;
        }

        return $credit;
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
    private function booleanInput(mixed $raw): bool {
        return in_array($raw, [true, 1, '1', 'true', 't', 'yes', 'on'], true);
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

    /** @param mixed $raw @return int[] */
    private function cleanIdList(mixed $raw): array {
        if (!is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $raw), fn (int $id): bool => $id > 0)));
    }
}
