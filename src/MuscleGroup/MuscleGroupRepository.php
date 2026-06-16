<?php

declare(strict_types=1);

namespace App\MuscleGroup;

use PDO;
use RuntimeException;

final class MuscleGroupRepository {
    public function __construct(
        private PDO $pdo,
        private ?int $userId = null,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function all(): array {
        $stmt = $this->pdo->prepare('SELECT id, name, weekly_goal FROM muscle_groups WHERE user_id = :user_id ORDER BY name');
        $stmt->execute(['user_id' => $this->requireUserId()]);
        return $stmt->fetchAll();
    }

    /** @return ?array<string, mixed> */
    public function find(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT id, name, weekly_goal FROM muscle_groups WHERE id = :id AND user_id = :user_id');
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->requireUserId(),
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name, int $weeklyGoal): void {
        $stmt = $this->pdo->prepare('INSERT INTO muscle_groups (name, weekly_goal, user_id) VALUES (:name, :weekly_goal, :user_id)');
        $stmt->execute([
            'name' => $name,
            'weekly_goal' => $weeklyGoal,
            'user_id' => $this->requireUserId(),
        ]);
    }

    public function update(int $id, string $name, int $weeklyGoal): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            UPDATE muscle_groups
            SET name = :name,
                weekly_goal = :weekly_goal
            WHERE id = :id
              AND user_id = :user_id
        SQL);
        $stmt->execute([
            'id' => $id,
            'name' => $name,
            'weekly_goal' => $weeklyGoal,
            'user_id' => $this->requireUserId(),
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    public function weeklyProgress(): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            WITH week_bounds AS (
                SELECT
                    date_trunc('week', now() + interval '1 day') - interval '1 day' AS week_start
            ), progress AS (
                SELECT
                    mg.id,
                    mg.name,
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
                GROUP BY mg.id, mg.name, mg.weekly_goal
            )
            SELECT
                p.id,
                p.name,
                p.weekly_goal,
                p.sets_completed,
                COALESCE(categories.names, '') AS categories,
                COALESCE(categories.entries_json, '[]') AS categories_json
            FROM progress p
            LEFT JOIN LATERAL (
                SELECT
                    string_agg(c.name, ', ' ORDER BY c.name) AS names,
                    COALESCE(json_agg(json_build_object('id', c.id, 'name', c.name) ORDER BY c.name)::text, '[]') AS entries_json
                FROM muscle_group_category_memberships m
                JOIN muscle_group_categories c
                    ON c.id = m.category_id
                    AND c.user_id = :user_id
                WHERE m.muscle_group_id = p.id
                  AND m.user_id = :user_id
            ) categories ON TRUE
            ORDER BY p.name
        SQL);
        $stmt->execute(['user_id' => $this->requireUserId()]);

        return $stmt->fetchAll();
    }

    private function requireUserId(): int {
        if ($this->userId === null) {
            throw new RuntimeException('MuscleGroupRepository requires an authenticated user id.');
        }

        return $this->userId;
    }
}
