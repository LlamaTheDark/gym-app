<?php

declare(strict_types=1);

namespace App\WorkoutPlan;

use PDO;
use RuntimeException;
use Throwable;

final class WorkoutPlanRepository {
    public function __construct(private PDO $pdo, private ?int $userId = null) {}

    /** @return array<int, array<string, mixed>> */
    public function all(): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT wp.id, wp.name, wp.created_at, wp.updated_at,
                   COUNT(wpi.id)::integer AS exercise_count,
                   COALESCE(SUM(wpi.sets), 0)::integer AS total_sets
            FROM workout_plans wp
            LEFT JOIN workout_plan_items wpi
              ON wpi.workout_plan_id = wp.id AND wpi.user_id = :user_id
            WHERE wp.user_id = :user_id
            GROUP BY wp.id, wp.name, wp.created_at, wp.updated_at
            ORDER BY wp.updated_at DESC, wp.id DESC
        SQL);
        $stmt->execute(['user_id' => $this->requireUserId()]);
        return $stmt->fetchAll();
    }

    /** @return ?array<string, mixed> */
    public function find(int $id): ?array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT id, name, created_at, updated_at
            FROM workout_plans
            WHERE id = :id AND user_id = :user_id
        SQL);
        $stmt->execute(['id' => $id, 'user_id' => $this->requireUserId()]);
        $plan = $stmt->fetch();
        if ($plan === false) {
            return null;
        }

        $plan['items'] = $this->items($id);
        return $plan;
    }

    /** @return array<int, array<string, mixed>> */
    private function items(int $planId): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT wpi.id, wpi.exercise_id, e.name AS exercise_name,
                   wpi.position, wpi.sets, wpi.reps
            FROM workout_plan_items wpi
            JOIN exercises e ON e.id = wpi.exercise_id AND e.user_id = :user_id
            WHERE wpi.workout_plan_id = :plan_id AND wpi.user_id = :user_id
            ORDER BY wpi.position, wpi.id
        SQL);
        $stmt->execute(['plan_id' => $planId, 'user_id' => $this->requireUserId()]);
        return $stmt->fetchAll();
    }

    /** @param array<int, array{exercise_id:int, sets:int, reps:int, position:int}> $items */
    public function create(string $name, array $items): int {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(<<<'SQL'
                INSERT INTO workout_plans (user_id, name)
                VALUES (:user_id, :name)
                RETURNING id
            SQL);
            $stmt->execute(['user_id' => $this->requireUserId(), 'name' => $name]);
            $id = (int) $stmt->fetchColumn();
            $this->insertItems($id, $items);
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /** @param array<int, array{exercise_id:int, sets:int, reps:int, position:int}> $items */
    public function update(int $id, string $name, array $items): bool {
        $this->pdo->beginTransaction();
        try {
            $lock = $this->pdo->prepare('SELECT id FROM workout_plans WHERE id = :id AND user_id = :user_id FOR UPDATE');
            $lock->execute(['id' => $id, 'user_id' => $this->requireUserId()]);
            if ($lock->fetchColumn() === false) {
                $this->pdo->rollBack();
                return false;
            }

            $this->pdo->prepare(<<<'SQL'
                UPDATE workout_plans
                SET name = :name, updated_at = CURRENT_TIMESTAMP
                WHERE id = :id AND user_id = :user_id
            SQL)->execute(['name' => $name, 'id' => $id, 'user_id' => $this->requireUserId()]);
            $this->pdo->prepare('DELETE FROM workout_plan_items WHERE workout_plan_id = :id AND user_id = :user_id')
                ->execute(['id' => $id, 'user_id' => $this->requireUserId()]);
            $this->insertItems($id, $items);
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): void {
        $stmt = $this->pdo->prepare('DELETE FROM workout_plans WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $this->requireUserId()]);
    }

    /** @return array<int, array<string, mixed>> */
    public function logsForDay(string $date): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT el.exercise_id, el.sets, el.reps
            FROM exercise_log el
            JOIN exercises e ON e.id = el.exercise_id AND e.user_id = :user_id
            WHERE el.user_id = :user_id
              AND (el.exercise_time AT TIME ZONE 'America/Denver')::date = CAST(:exercise_day AS date)
            ORDER BY el.manual_order ASC NULLS LAST, el.exercise_time ASC, el.id ASC
        SQL);
        $stmt->execute(['user_id' => $this->requireUserId(), 'exercise_day' => $date]);
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function pinnedCategoryProjection(int $planId): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            WITH week_bounds AS (
                SELECT date_trunc('week', now() + interval '1 day') - interval '1 day' AS week_start
            ), group_progress AS (
                SELECT mg.id, mg.weekly_goal,
                       COALESCE(current_progress.sets_completed, 0)::numeric(10,2) AS current_sets,
                       COALESCE(planned_progress.sets_planned, 0)::numeric(10,2) AS planned_sets
                FROM muscle_groups mg
                CROSS JOIN week_bounds wb
                LEFT JOIN LATERAL (
                    SELECT SUM(el.sets * gw.set_credit) AS sets_completed
                    FROM groups_worked gw
                    JOIN exercise_log el
                      ON el.exercise_id = gw.exercise_id
                     AND el.user_id = :user_id
                     AND el.exercise_time >= wb.week_start
                     AND el.exercise_time < wb.week_start + interval '1 week'
                     AND el.counts_toward_goals = TRUE
                    WHERE gw.muscle_group_id = mg.id AND gw.user_id = :user_id
                ) current_progress ON TRUE
                LEFT JOIN LATERAL (
                    SELECT SUM(wpi.sets * gw.set_credit) AS sets_planned
                    FROM workout_plan_items wpi
                    JOIN workout_plans wp
                      ON wp.id = wpi.workout_plan_id AND wp.user_id = :user_id
                    JOIN groups_worked gw
                      ON gw.exercise_id = wpi.exercise_id
                     AND gw.muscle_group_id = mg.id
                     AND gw.user_id = :user_id
                    WHERE wpi.workout_plan_id = :plan_id AND wpi.user_id = :user_id
                ) planned_progress ON TRUE
                WHERE mg.user_id = :user_id
            )
            SELECT c.id, c.name,
                   COALESCE(SUM(LEAST(gp.current_sets, gp.weekly_goal)), 0)::numeric(10,2) AS current_sets,
                   COALESCE(SUM(LEAST(gp.current_sets + gp.planned_sets, gp.weekly_goal)), 0)::numeric(10,2) AS projected_sets,
                   COALESCE(SUM(gp.weekly_goal), 0)::integer AS weekly_goal,
                   COALESCE(SUM(gp.planned_sets), 0)::numeric(10,2) AS raw_planned_sets
            FROM dashboard_pins p
            JOIN muscle_group_categories c
              ON c.id = p.pinnable_id AND c.user_id = :user_id
            LEFT JOIN muscle_group_category_memberships m
              ON m.category_id = c.id AND m.user_id = :user_id
            LEFT JOIN group_progress gp ON gp.id = m.muscle_group_id
            WHERE p.user_id = :user_id AND p.pinnable_type = 'muscle_group_category'
            GROUP BY c.id, c.name, p.created_at, p.id
            ORDER BY p.created_at, p.id, c.name
        SQL);
        $stmt->execute(['user_id' => $this->requireUserId(), 'plan_id' => $planId]);
        return $stmt->fetchAll();
    }

    /** @param array<int, array{id:int, sets:int, reps:int}> $submittedItems */
    public function enact(int $planId, string $exerciseTime, array $submittedItems): bool {
        $userId = $this->requireUserId();
        $this->pdo->beginTransaction();
        try {
            $planLock = $this->pdo->prepare('SELECT id FROM workout_plans WHERE id = :id AND user_id = :user_id FOR UPDATE');
            $planLock->execute(['id' => $planId, 'user_id' => $userId]);
            if ($planLock->fetchColumn() === false) {
                $this->pdo->rollBack();
                return false;
            }

            $itemStmt = $this->pdo->prepare(<<<'SQL'
                SELECT wpi.id, wpi.exercise_id
                FROM workout_plan_items wpi
                JOIN exercises e ON e.id = wpi.exercise_id AND e.user_id = :user_id
                WHERE wpi.workout_plan_id = :plan_id AND wpi.user_id = :user_id
                ORDER BY wpi.position, wpi.id
                FOR UPDATE OF wpi
            SQL);
            $itemStmt->execute(['plan_id' => $planId, 'user_id' => $userId]);
            $storedItems = $itemStmt->fetchAll();

            $submittedById = [];
            foreach ($submittedItems as $item) {
                $submittedById[$item['id']] = $item;
            }
            if (count($storedItems) !== count($submittedItems)
                || count($submittedById) !== count($submittedItems)) {
                $this->pdo->rollBack();
                return false;
            }
            foreach ($storedItems as $item) {
                if (!isset($submittedById[(int) $item['id']])) {
                    $this->pdo->rollBack();
                    return false;
                }
            }

            $dayLock = $this->pdo->prepare(<<<'SQL'
                SELECT id
                FROM exercise_log
                WHERE user_id = :user_id
                  AND (exercise_time AT TIME ZONE 'America/Denver')::date =
                      (CAST(:exercise_time AS timestamptz) AT TIME ZONE 'America/Denver')::date
                ORDER BY manual_order ASC NULLS LAST, exercise_time ASC, id ASC
                FOR UPDATE
            SQL);
            $dayLock->execute(['user_id' => $userId, 'exercise_time' => $exerciseTime]);
            $existingLogIds = array_map('intval', $dayLock->fetchAll(PDO::FETCH_COLUMN));

            $updateOrder = $this->pdo->prepare(<<<'SQL'
                UPDATE exercise_log
                SET manual_order = :manual_order
                WHERE id = :id
                  AND user_id = :user_id
            SQL);
            foreach ($existingLogIds as $index => $existingLogId) {
                $updateOrder->execute([
                    'manual_order' => $index + 1,
                    'id' => $existingLogId,
                    'user_id' => $userId,
                ]);
            }
            $nextOrder = count($existingLogIds);

            $insert = $this->pdo->prepare(<<<'SQL'
                INSERT INTO exercise_log (
                    exercise_id, user_id, exercise_time, sets, reps,
                    weight, rpe, note, counts_toward_goals, manual_order
                ) VALUES (
                    :exercise_id, :user_id, :exercise_time, :sets, :reps,
                    NULL, NULL, NULL, TRUE, :manual_order
                )
            SQL);
            foreach ($storedItems as $index => $storedItem) {
                $volume = $submittedById[(int) $storedItem['id']];
                $insert->execute([
                    'exercise_id' => (int) $storedItem['exercise_id'],
                    'user_id' => $userId,
                    'exercise_time' => $exerciseTime,
                    'sets' => $volume['sets'],
                    'reps' => $volume['reps'],
                    'manual_order' => $nextOrder + $index + 1,
                ]);
            }

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /** @param array<int, array{exercise_id:int, sets:int, reps:int, position:int}> $items */
    private function insertItems(int $planId, array $items): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            INSERT INTO workout_plan_items
                (workout_plan_id, exercise_id, user_id, position, sets, reps)
            VALUES
                (:workout_plan_id, :exercise_id, :user_id, :position, :sets, :reps)
        SQL);
        foreach ($items as $item) {
            $stmt->execute([
                'workout_plan_id' => $planId,
                'exercise_id' => $item['exercise_id'],
                'user_id' => $this->requireUserId(),
                'position' => $item['position'],
                'sets' => $item['sets'],
                'reps' => $item['reps'],
            ]);
        }
    }

    private function rollBack(): void {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    private function requireUserId(): int {
        if ($this->userId === null) {
            throw new RuntimeException('WorkoutPlanRepository requires an authenticated user id.');
        }
        return $this->userId;
    }
}
