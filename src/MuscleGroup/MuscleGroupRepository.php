<?php

declare(strict_types=1);

namespace App\MuscleGroup;

use PDO;

final class MuscleGroupRepository {
    public function __construct(private PDO $pdo) {}

    /** @return array<int, array<string, mixed>> */
    public function all(): array {
        $stmt = $this->pdo->query('SELECT id, name, weekly_goal FROM muscle_groups ORDER BY name');
        return $stmt->fetchAll();
    }

    /** @return ?array<string, mixed> */
    public function find(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT id, name, weekly_goal FROM muscle_groups WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name, int $weeklyGoal): void {
        $stmt = $this->pdo->prepare('INSERT INTO muscle_groups (name, weekly_goal) VALUES (:name, :weekly_goal)');
        $stmt->execute([
            'name' => $name,
            'weekly_goal' => $weeklyGoal,
        ]);
    }

    public function update(int $id, string $name, int $weeklyGoal): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            UPDATE muscle_groups
            SET name = :name,
                weekly_goal = :weekly_goal
            WHERE id = :id
        SQL);
        $stmt->execute([
            'id' => $id,
            'name' => $name,
            'weekly_goal' => $weeklyGoal,
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    public function weeklyProgress(): array {
        $stmt = $this->pdo->query(<<<'SQL'
            SELECT
                mg.id,
                mg.name,
                mg.weekly_goal,
                COALESCE(SUM(el.sets * gw.set_credit), 0)::numeric(10,2) AS sets_completed
            FROM muscle_groups mg
            LEFT JOIN groups_worked gw ON gw.muscle_group_id = mg.id
            LEFT JOIN exercise_log el
                ON el.exercise_id = gw.exercise_id
                AND el.exercise_time >= date_trunc('week', now())
                AND el.exercise_time < date_trunc('week', now()) + interval '1 week'
                AND el.counts_toward_goals = TRUE
            GROUP BY mg.id, mg.name, mg.weekly_goal
            ORDER BY mg.name
        SQL);

        return $stmt->fetchAll();
    }
}
