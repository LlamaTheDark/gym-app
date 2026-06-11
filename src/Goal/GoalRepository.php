<?php

declare(strict_types=1);

namespace App\Goal;

use PDO;

final class GoalRepository {
    public function __construct(private PDO $pdo) {}

    /** @return array<int, array<string, mixed>> */
    public function allWithLatestProgress(): array {
        $stmt = $this->pdo->query(<<<'SQL'
            SELECT
                g.id,
                g.name,
                g.goal_value,
                g.exercise_id,
                e.name AS exercise_name,
                latest.new_value AS current_value,
                latest.date_logged AS last_logged_at
            FROM goals g
            LEFT JOIN exercises e ON e.id = g.exercise_id
            LEFT JOIN LATERAL (
                SELECT gl.new_value, gl.date_logged
                FROM goals_log gl
                WHERE gl.goal_id = g.id
                ORDER BY gl.date_logged DESC, gl.id DESC
                LIMIT 1
            ) latest ON true
            ORDER BY g.name
        SQL);

        return $stmt->fetchAll();
    }

    /** @return ?array<string, mixed> */
    public function findWithLatestProgress(int $id): ?array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT
                g.id,
                g.name,
                g.goal_value,
                g.exercise_id,
                e.name AS exercise_name,
                latest.new_value AS current_value,
                latest.date_logged AS last_logged_at
            FROM goals g
            LEFT JOIN exercises e ON e.id = g.exercise_id
            LEFT JOIN LATERAL (
                SELECT gl.new_value, gl.date_logged
                FROM goals_log gl
                WHERE gl.goal_id = g.id
                ORDER BY gl.date_logged DESC, gl.id DESC
                LIMIT 1
            ) latest ON true
            WHERE g.id = :id
        SQL);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name, float $goalValue, ?int $exerciseId): int {
        $stmt = $this->pdo->prepare(<<<'SQL'
            INSERT INTO goals (name, goal_value, exercise_id)
            VALUES (:name, :goal_value, :exercise_id)
            RETURNING id
        SQL);
        $stmt->execute([
            'name' => $name,
            'goal_value' => $goalValue,
            'exercise_id' => $exerciseId,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function addProgressLog(int $goalId, float $newValue): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            INSERT INTO goals_log (goal_id, new_value)
            VALUES (:goal_id, :new_value)
        SQL);
        $stmt->execute([
            'goal_id' => $goalId,
            'new_value' => $newValue,
        ]);
    }

    /** @return array<int, array<string, mixed>> */
    public function logs(): array {
        $stmt = $this->pdo->query(<<<'SQL'
            SELECT
                gl.id,
                gl.goal_id,
                g.name AS goal_name,
                g.goal_value,
                gl.date_logged,
                gl.new_value
            FROM goals_log gl
            JOIN goals g ON g.id = gl.goal_id
            ORDER BY gl.date_logged DESC, gl.id DESC
        SQL);

        return $stmt->fetchAll();
    }
}
