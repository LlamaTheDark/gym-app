<?php

declare(strict_types=1);

namespace App\Exercise;

use PDO;
use RuntimeException;
use Throwable;

final class ExerciseRepository {
    public function __construct(
        private PDO $pdo,
        private ?int $userId = null,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function all(): array {
        $stmt = $this->pdo->prepare('SELECT id, name FROM exercises WHERE user_id = :user_id ORDER BY name');
        $stmt->execute(['user_id' => $this->requireUserId()]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function allWithMuscleGroups(?int $muscleGroupId = null, ?int $categoryId = null): array {
        $where = ['e.user_id = :user_id'];
        $params = ['user_id' => $this->requireUserId()];

        if ($muscleGroupId !== null) {
            $where[] = <<<'SQL'
                EXISTS (
                    SELECT 1
                    FROM groups_worked filter_gw
                    WHERE filter_gw.exercise_id = e.id
                      AND filter_gw.muscle_group_id = :muscle_group_id
                      AND filter_gw.user_id = :user_id
                )
            SQL;
            $params['muscle_group_id'] = $muscleGroupId;
        }

        if ($categoryId !== null) {
            $where[] = <<<'SQL'
                EXISTS (
                    SELECT 1
                    FROM groups_worked filter_gw
                    JOIN muscle_group_category_memberships filter_m
                        ON filter_m.muscle_group_id = filter_gw.muscle_group_id
                        AND filter_m.user_id = :user_id
                    JOIN muscle_group_categories filter_c
                        ON filter_c.id = filter_m.category_id
                        AND filter_c.user_id = :user_id
                    WHERE filter_gw.exercise_id = e.id
                      AND filter_gw.user_id = :user_id
                      AND filter_m.category_id = :category_id
                )
            SQL;
            $params['category_id'] = $categoryId;
        }

        $stmt = $this->pdo->prepare(sprintf(<<<'SQL'
            SELECT
                e.id,
                e.name,
                COALESCE(muscles.names, '') AS muscle_groups,
                COALESCE(muscles.entries_json, '[]') AS muscle_groups_json,
                COALESCE(muscles.muscle_group_count, 0) AS muscle_group_count,
                COALESCE(categories.names, '') AS categories,
                COALESCE(categories.entries_json, '[]') AS categories_json,
                COALESCE(categories.category_count, 0) AS category_count
            FROM exercises e
            LEFT JOIN LATERAL (
                SELECT
                    string_agg(
                        mg.name || CASE
                            WHEN gw.set_credit = 1 THEN ''
                            ELSE ' ×' || gw.set_credit::text
                        END,
                        ', '
                        ORDER BY mg.name
                    ) AS names,
                    COALESCE(
                        json_agg(
                            json_build_object(
                                'id', mg.id,
                                'name', mg.name,
                                'set_credit', gw.set_credit::text,
                                'display_name', mg.name || CASE
                                    WHEN gw.set_credit = 1 THEN ''
                                    ELSE ' ×' || gw.set_credit::text
                                END
                            )
                            ORDER BY mg.name
                        )::text,
                        '[]'
                    ) AS entries_json,
                    COUNT(mg.id) AS muscle_group_count
                FROM groups_worked gw
                JOIN muscle_groups mg
                    ON mg.id = gw.muscle_group_id
                    AND mg.user_id = :user_id
                WHERE gw.exercise_id = e.id
                  AND gw.user_id = :user_id
            ) muscles ON TRUE
            LEFT JOIN LATERAL (
                SELECT
                    string_agg(category_list.name, ', ' ORDER BY category_list.name) AS names,
                    COALESCE(
                        json_agg(
                            json_build_object('id', category_list.id, 'name', category_list.name)
                            ORDER BY category_list.name
                        )::text,
                        '[]'
                    ) AS entries_json,
                    COUNT(category_list.id) AS category_count
                FROM (
                    SELECT DISTINCT c.id, c.name
                    FROM groups_worked gw
                    JOIN muscle_group_category_memberships m
                        ON m.muscle_group_id = gw.muscle_group_id
                        AND m.user_id = :user_id
                    JOIN muscle_group_categories c
                        ON c.id = m.category_id
                        AND c.user_id = :user_id
                    WHERE gw.exercise_id = e.id
                      AND gw.user_id = :user_id
                ) category_list
            ) categories ON TRUE
            WHERE %s
            ORDER BY e.name
        SQL, implode("
              AND ", $where)));
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /** @return ?array<string, mixed> */
    public function find(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT id, name FROM exercises WHERE id = :id AND user_id = :user_id');
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->requireUserId(),
        ]);
        $exercise = $stmt->fetch();

        return $exercise === false ? null : $exercise;
    }

    /** @return array<int, string> */
    public function muscleGroupCredits(int $exerciseId): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT muscle_group_id, set_credit::text AS set_credit
            FROM groups_worked
            WHERE exercise_id = :exercise_id
              AND user_id = :user_id
        SQL);
        $stmt->execute([
            'exercise_id' => $exerciseId,
            'user_id' => $this->requireUserId(),
        ]);

        $credits = [];
        foreach ($stmt->fetchAll() as $row) {
            $credits[(int) $row['muscle_group_id']] = (string) $row['set_credit'];
        }

        return $credits;
    }

    public function create(string $name): int {
        $stmt = $this->pdo->prepare('INSERT INTO exercises (name, user_id) VALUES (:name, :user_id) RETURNING id');
        $stmt->execute([
            'name' => $name,
            'user_id' => $this->requireUserId(),
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function update(int $id, string $name): void {
        $stmt = $this->pdo->prepare('UPDATE exercises SET name = :name WHERE id = :id AND user_id = :user_id');
        $stmt->execute([
            'id' => $id,
            'name' => $name,
            'user_id' => $this->requireUserId(),
        ]);
    }

    /** @param array<int, float> $muscleGroupCredits */
    public function syncMuscleGroups(int $exerciseId, array $muscleGroupCredits): void {
        $userId = $this->requireUserId();
        $this->pdo->beginTransaction();

        try {
            $this->pdo->prepare('DELETE FROM groups_worked WHERE exercise_id = :exercise_id AND user_id = :user_id')
                ->execute([
                    'exercise_id' => $exerciseId,
                    'user_id' => $userId,
                ]);

            $stmt = $this->pdo->prepare(<<<'SQL'
                INSERT INTO groups_worked (exercise_id, muscle_group_id, user_id, set_credit)
                VALUES (:exercise_id, :muscle_group_id, :user_id, :set_credit)
                ON CONFLICT (exercise_id, muscle_group_id) DO UPDATE
                SET set_credit = EXCLUDED.set_credit,
                    user_id = EXCLUDED.user_id
            SQL);

            foreach ($muscleGroupCredits as $muscleGroupId => $setCredit) {
                $stmt->execute([
                    'exercise_id' => $exerciseId,
                    'muscle_group_id' => $muscleGroupId,
                    'user_id' => $userId,
                    'set_credit' => $setCredit,
                ]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @param string[] $supportedRpes @return array<int, array<string, mixed>> */
    public function recentEstimatableLogsForExercise(int $exerciseId, array $supportedRpes, int $limit = 5): array {
        if ($supportedRpes === []) {
            return [];
        }

        $rpePlaceholders = [];
        $params = [
            'exercise_id' => $exerciseId,
            'user_id' => $this->requireUserId(),
            'limit' => $limit,
        ];

        foreach (array_values($supportedRpes) as $index => $rpe) {
            $key = 'rpe' . $index;
            $rpePlaceholders[] = ':' . $key;
            $params[$key] = $rpe;
        }

        $stmt = $this->pdo->prepare(sprintf(<<<'SQL'
            WITH recent_logs AS (
                SELECT
                    id,
                    exercise_id,
                    exercise_time,
                    sets,
                    reps,
                    weight,
                    rpe
                FROM exercise_log
                WHERE exercise_id = :exercise_id
                  AND user_id = :user_id
                ORDER BY exercise_time DESC, id DESC
                LIMIT :limit
            )
            SELECT
                el.id,
                el.exercise_id,
                e.name AS exercise_name,
                el.exercise_time,
                el.sets,
                el.reps,
                el.weight,
                el.rpe
            FROM recent_logs el
            JOIN exercises e
                ON e.id = el.exercise_id
                AND e.user_id = :user_id
            WHERE el.weight IS NOT NULL
              AND el.weight > 0
              AND el.reps IS NOT NULL
              AND el.reps BETWEEN 1 AND 10
              AND el.sets IS NOT NULL
              AND el.rpe IS NOT NULL
              AND el.rpe IN (%s)
            ORDER BY el.exercise_time DESC, el.id DESC
        SQL, implode(', ', $rpePlaceholders)));

        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, in_array($key, ['limit', 'exercise_id', 'user_id'], true) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }


    /** @param array<int, int> $logIds */
    public function reorderLogs(array $logIds): bool {
        $userId = $this->requireUserId();
        $idPlaceholders = [];
        $params = ['user_id' => $userId];

        foreach ($logIds as $index => $logId) {
            $key = 'log_id_' . $index;
            $idPlaceholders[] = ':' . $key;
            $params[$key] = $logId;
        }

        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(sprintf(<<<'SQL'
                SELECT
                    id,
                    (exercise_time AT TIME ZONE 'America/Denver')::date::text AS exercise_day
                FROM exercise_log
                WHERE user_id = :user_id
                  AND id IN (%s)
                FOR UPDATE
            SQL, implode(', ', $idPlaceholders)));
            $stmt->execute($params);
            $selectedLogs = $stmt->fetchAll();

            if (count($selectedLogs) !== count($logIds)) {
                $this->pdo->rollBack();
                return false;
            }

            $exerciseDays = array_values(array_unique(array_column($selectedLogs, 'exercise_day')));
            if (count($exerciseDays) !== 1) {
                $this->pdo->rollBack();
                return false;
            }

            $dayStmt = $this->pdo->prepare(<<<'SQL'
                SELECT id
                FROM exercise_log
                WHERE user_id = :user_id
                  AND (exercise_time AT TIME ZONE 'America/Denver')::date = CAST(:exercise_day AS date)
                FOR UPDATE
            SQL);
            $dayStmt->execute([
                'user_id' => $userId,
                'exercise_day' => $exerciseDays[0],
            ]);
            $dayLogIds = array_map('intval', $dayStmt->fetchAll(PDO::FETCH_COLUMN));

            $requestedIds = $logIds;
            sort($requestedIds);
            sort($dayLogIds);
            if ($requestedIds !== $dayLogIds) {
                $this->pdo->rollBack();
                return false;
            }

            $updateStmt = $this->pdo->prepare(<<<'SQL'
                UPDATE exercise_log
                SET manual_order = :manual_order
                WHERE id = :id
                  AND user_id = :user_id
            SQL);

            foreach ($logIds as $index => $logId) {
                $updateStmt->execute([
                    'manual_order' => $index + 1,
                    'id' => $logId,
                    'user_id' => $userId,
                ]);
            }

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }


    /** @return array<int, array<string, mixed>> */
    public function recentLogsForExercise(int $exerciseId, int $limit = 3, ?int $excludeLogId = null): array {
        $excludeSql = $excludeLogId === null ? '' : 'AND el.id <> :exclude_log_id';

        $stmt = $this->pdo->prepare(<<<SQL
            SELECT
                el.id,
                el.exercise_id,
                el.exercise_time,
                el.sets,
                el.reps,
                el.weight,
                el.rpe,
                el.counts_toward_goals
            FROM exercise_log el
            JOIN exercises e
                ON e.id = el.exercise_id
                AND e.user_id = :user_id
            WHERE el.exercise_id = :exercise_id
              AND el.user_id = :user_id
              {$excludeSql}
            ORDER BY el.exercise_time DESC, el.id DESC
            LIMIT :limit
        SQL);

        $stmt->bindValue(':exercise_id', $exerciseId, PDO::PARAM_INT);
        $stmt->bindValue(':user_id', $this->requireUserId(), PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        if ($excludeLogId !== null) {
            $stmt->bindValue(':exclude_log_id', $excludeLogId, PDO::PARAM_INT);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function exists(int $id): bool {
        $stmt = $this->pdo->prepare('SELECT EXISTS(SELECT 1 FROM exercises WHERE id = :id AND user_id = :user_id)');
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->requireUserId(),
        ]);
        return (bool) $stmt->fetchColumn();
    }

    /** @param array{exercise_id:int, exercise_time:string, sets:int, reps:int, weight:?float, rpe:?float, note:?string, counts_toward_goals:string} $data */
    public function addLog(array $data): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            INSERT INTO exercise_log (exercise_id, user_id, exercise_time, sets, reps, weight, rpe, note, counts_toward_goals)
            VALUES (:exercise_id, :user_id, :exercise_time, :sets, :reps, :weight, :rpe, :note, :counts_toward_goals)
        SQL);

        $stmt->execute([
            ...$data,
            'user_id' => $this->requireUserId(),
        ]);
    }

    /** @return ?array<string, mixed> */
    public function findLog(int $id): ?array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT
                el.id,
                el.exercise_id,
                e.name AS exercise_name,
                el.time_logged,
                el.exercise_time,
                el.sets,
                el.reps,
                el.weight,
                el.rpe,
                el.note,
                el.counts_toward_goals
            FROM exercise_log el
            JOIN exercises e
                ON e.id = el.exercise_id
                AND e.user_id = :user_id
            WHERE el.id = :id
              AND el.user_id = :user_id
        SQL);

        $stmt->execute([
            'id' => $id,
            'user_id' => $this->requireUserId(),
        ]);
        $log = $stmt->fetch();

        return $log === false ? null : $log;
    }

    /** @param array{exercise_id:int, exercise_time:string, sets:int, reps:int, weight:?float, rpe:?float, note:?string, counts_toward_goals:string} $data */
    public function updateLog(int $id, array $data): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            UPDATE exercise_log
            SET
                exercise_id = :exercise_id,
                manual_order = CASE
                    WHEN (exercise_time AT TIME ZONE 'America/Denver')::date =
                         (CAST(:manual_order_exercise_time AS timestamptz) AT TIME ZONE 'America/Denver')::date
                    THEN manual_order
                    ELSE NULL
                END,
                exercise_time = :exercise_time,
                sets = :sets,
                reps = :reps,
                weight = :weight,
                rpe = :rpe,
                note = :note,
                counts_toward_goals = :counts_toward_goals
            WHERE id = :id
              AND user_id = :user_id
        SQL);

        $stmt->execute([
            ...$data,
            'id' => $id,
            'user_id' => $this->requireUserId(),
            'manual_order_exercise_time' => $data['exercise_time'],
        ]);
    }

    public function deleteLog(int $id): void {
        $stmt = $this->pdo->prepare('DELETE FROM exercise_log WHERE id = :id AND user_id = :user_id');
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->requireUserId(),
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    public function logsBetween(string $start, string $end): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT
                el.id,
                el.exercise_id,
                e.name AS exercise_name,
                el.time_logged,
                el.exercise_time,
                el.sets,
                el.reps,
                el.weight,
                el.rpe,
                el.note,
                el.counts_toward_goals
            FROM exercise_log el
            JOIN exercises e
                ON e.id = el.exercise_id
                AND e.user_id = :user_id
            WHERE el.user_id = :user_id
              AND el.exercise_time >= :start
              AND el.exercise_time < :end
            ORDER BY
                (el.exercise_time AT TIME ZONE 'America/Denver')::date DESC,
                el.manual_order ASC NULLS FIRST,
                el.exercise_time DESC,
                el.id DESC
        SQL);
        $stmt->execute([
            'user_id' => $this->requireUserId(),
            'start' => $start,
            'end' => $end,
        ]);

        return $stmt->fetchAll();
    }

    public function hasLogsBefore(string $before): bool {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT EXISTS(
                SELECT 1
                FROM exercise_log
                WHERE user_id = :user_id
                  AND exercise_time < :before
            )
        SQL);
        $stmt->execute([
            'user_id' => $this->requireUserId(),
            'before' => $before,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    private function requireUserId(): int {
        if ($this->userId === null) {
            throw new RuntimeException('ExerciseRepository requires an authenticated user id.');
        }

        return $this->userId;
    }
}
