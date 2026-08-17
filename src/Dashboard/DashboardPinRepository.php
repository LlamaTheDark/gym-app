<?php

declare(strict_types=1);

namespace App\Dashboard;

use PDO;
use RuntimeException;

final class DashboardPinRepository {
    public function __construct(
        private PDO $pdo,
        private ?int $userId = null,
    ) {}

    /** @return int[] */
    public function pinnedIds(string $type): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT pinnable_id
            FROM dashboard_pins
            WHERE user_id = :user_id
              AND pinnable_type = :type
            ORDER BY created_at, id
        SQL);
        $stmt->execute([
            'user_id' => $this->requireUserId(),
            'type' => $type,
        ]);

        return array_map('intval', array_column($stmt->fetchAll(), 'pinnable_id'));
    }

    public function pin(string $type, int $id): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            INSERT INTO dashboard_pins (user_id, pinnable_type, pinnable_id)
            VALUES (:user_id, :type, :id)
            ON CONFLICT (user_id, pinnable_type, pinnable_id) DO NOTHING
        SQL);
        $stmt->execute([
            'user_id' => $this->requireUserId(),
            'type' => $type,
            'id' => $id,
        ]);
    }

    public function unpin(string $type, int $id): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            DELETE FROM dashboard_pins
            WHERE user_id = :user_id
              AND pinnable_type = :type
              AND pinnable_id = :id
        SQL);
        $stmt->execute([
            'user_id' => $this->requireUserId(),
            'type' => $type,
            'id' => $id,
        ]);
    }

    public function pinnableExists(string $type, int $id): bool {
        $userId = $this->requireUserId();

        $sql = match ($type) {
            'goal' => 'SELECT EXISTS(SELECT 1 FROM goals WHERE id = :id AND user_id = :user_id)',
            'muscle_group' => 'SELECT EXISTS(SELECT 1 FROM muscle_groups WHERE id = :id AND user_id = :user_id)',
            'muscle_group_category' => 'SELECT EXISTS(SELECT 1 FROM muscle_group_categories WHERE id = :id AND user_id = :user_id)',
            default => null,
        };

        if ($sql === null) {
            return false;
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
        ]);

        return (bool) $stmt->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public function pinnedGoals(): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT
                g.id,
                g.name,
                g.goal_value,
                g.exercise_id,
                g.archived_at,
                g.retired_at,
                e.name AS exercise_name,
                latest.new_value AS current_value,
                latest.date_logged AS last_logged_at,
                p.created_at AS pinned_at
            FROM dashboard_pins p
            JOIN goals g
                ON g.id = p.pinnable_id
                AND g.user_id = :user_id
            LEFT JOIN exercises e
                ON e.id = g.exercise_id
                AND e.user_id = :user_id
            LEFT JOIN LATERAL (
                SELECT gl.new_value, gl.date_logged
                FROM goals_log gl
                WHERE gl.goal_id = g.id
                  AND gl.user_id = :user_id
                ORDER BY gl.date_logged DESC, gl.id DESC
                LIMIT 1
            ) latest ON TRUE
            WHERE p.user_id = :user_id
              AND p.pinnable_type = 'goal'
            ORDER BY p.created_at, p.id, g.name
        SQL);
        $stmt->execute(['user_id' => $this->requireUserId()]);

        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function pinnedMuscleGroups(): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            WITH week_bounds AS (
                SELECT date_trunc('week', now() + interval '1 day') - interval '1 day' AS week_start
            ), progress AS (
                SELECT
                    mg.id,
                    mg.name,
                    mg.weekly_goal,
                    p.created_at AS pinned_at,
                    COALESCE(SUM(el.sets * gw.set_credit), 0)::numeric(10,2) AS sets_completed
                FROM dashboard_pins p
                JOIN muscle_groups mg
                    ON mg.id = p.pinnable_id
                    AND mg.user_id = :user_id
                CROSS JOIN week_bounds wb
                LEFT JOIN groups_worked gw
                    ON gw.muscle_group_id = mg.id
                    AND gw.user_id = :user_id
                LEFT JOIN exercise_log el
                    ON el.exercise_id = gw.exercise_id
                    AND el.user_id = :user_id
                    AND el.exercise_time >= wb.week_start
                    AND el.exercise_time < wb.week_start + interval '1 week'
                    AND el.counts_toward_goals = TRUE
                WHERE p.user_id = :user_id
                  AND p.pinnable_type = 'muscle_group'
                GROUP BY mg.id, mg.name, mg.weekly_goal, p.created_at, p.id
            )
            SELECT
                progress.id,
                progress.name,
                progress.weekly_goal,
                progress.sets_completed,
                progress.pinned_at,
                COALESCE(categories.names, '') AS categories,
                COALESCE(categories.entries_json, '[]') AS categories_json
            FROM progress
            LEFT JOIN LATERAL (
                SELECT
                    string_agg(c.name, ', ' ORDER BY c.name) AS names,
                    COALESCE(json_agg(json_build_object('id', c.id, 'name', c.name) ORDER BY c.name)::text, '[]') AS entries_json
                FROM muscle_group_category_memberships m
                JOIN muscle_group_categories c
                    ON c.id = m.category_id
                    AND c.user_id = :user_id
                WHERE m.muscle_group_id = progress.id
                  AND m.user_id = :user_id
            ) categories ON TRUE
            ORDER BY progress.pinned_at, progress.name
        SQL);
        $stmt->execute(['user_id' => $this->requireUserId()]);

        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function pinnedMuscleGroupCategories(): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            WITH week_bounds AS (
                SELECT date_trunc('week', now() + interval '1 day') - interval '1 day' AS week_start
            ), group_progress AS (
                SELECT
                    mg.id,
                    mg.weekly_goal,
                    COALESCE(SUM(el.sets * gw.set_credit), 0)::numeric(10,2) AS sets_completed
                FROM muscle_groups mg
                CROSS JOIN week_bounds wb
                LEFT JOIN groups_worked gw
                    ON gw.muscle_group_id = mg.id
                    AND gw.user_id = :user_id
                LEFT JOIN exercise_log el
                    ON el.exercise_id = gw.exercise_id
                    AND el.user_id = :user_id
                    AND el.exercise_time >= wb.week_start
                    AND el.exercise_time < wb.week_start + interval '1 week'
                    AND el.counts_toward_goals = TRUE
                WHERE mg.user_id = :user_id
                GROUP BY mg.id, mg.weekly_goal
            )
            SELECT
                c.id,
                c.name,
                p.created_at AS pinned_at,
                COALESCE(SUM(LEAST(gp.sets_completed, gp.weekly_goal)), 0)::numeric(10,2) AS sets_completed,
                COALESCE(SUM(gp.weekly_goal), 0)::integer AS weekly_goal,
                COUNT(m.muscle_group_id) AS muscle_group_count
            FROM dashboard_pins p
            JOIN muscle_group_categories c
                ON c.id = p.pinnable_id
                AND c.user_id = :user_id
            LEFT JOIN muscle_group_category_memberships m
                ON m.category_id = c.id
                AND m.user_id = :user_id
            LEFT JOIN group_progress gp
                ON gp.id = m.muscle_group_id
            WHERE p.user_id = :user_id
              AND p.pinnable_type = 'muscle_group_category'
            GROUP BY c.id, c.name, p.created_at, p.id
            ORDER BY p.created_at, p.id, c.name
        SQL);
        $stmt->execute(['user_id' => $this->requireUserId()]);

        return $stmt->fetchAll();
    }

    private function requireUserId(): int {
        if ($this->userId === null) {
            throw new RuntimeException('DashboardPinRepository requires an authenticated user id.');
        }

        return $this->userId;
    }
}
