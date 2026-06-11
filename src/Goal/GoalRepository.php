<?php

declare(strict_types=1);

namespace App\Goal;

use PDO;
use RuntimeException;

final class GoalRepository {
    public function __construct(
        private PDO $pdo,
        private ?int $userId = null,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function allWithLatestProgress(string $status): array {
        $statusWhere = match ($status) {
            'archived' => 'AND g.archived_at IS NOT NULL',
            'retired' => 'AND g.retired_at IS NOT NULL',
            'all' => '',
            default => 'AND g.archived_at IS NULL AND g.retired_at IS NULL',
        };

        $stmt = $this->pdo->prepare(<<<SQL
            SELECT
                g.id,
                g.name,
                g.goal_value,
                g.exercise_id,
                g.archived_at,
                g.retired_at,
                e.name AS exercise_name,
                latest.new_value AS current_value,
                latest.date_logged AS last_logged_at
            FROM goals g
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
            ) latest ON true
            WHERE g.user_id = :user_id
            {$statusWhere}
        SQL);
        $stmt->execute(['user_id' => $this->requireUserId()]);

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
                g.archived_at,
                g.retired_at,
                e.name AS exercise_name,
                latest.new_value AS current_value,
                latest.date_logged AS last_logged_at
            FROM goals g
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
            ) latest ON true
            WHERE g.id = :id
              AND g.user_id = :user_id
        SQL);
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->requireUserId(),
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name, float $goalValue, ?int $exerciseId): int {
        $stmt = $this->pdo->prepare(<<<'SQL'
            INSERT INTO goals (name, goal_value, exercise_id, user_id)
            VALUES (:name, :goal_value, :exercise_id, :user_id)
            RETURNING id
        SQL);
        $stmt->execute([
            'name' => $name,
            'goal_value' => $goalValue,
            'exercise_id' => $exerciseId,
            'user_id' => $this->requireUserId(),
        ]);

        return (int) $stmt->fetchColumn();
    }

    public function updateDetails(int $id, string $name, float $goalValue, ?int $exerciseId): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            UPDATE goals
            SET name = :name,
                goal_value = :goal_value,
                exercise_id = :exercise_id
            WHERE id = :id
              AND user_id = :user_id
        SQL);
        $stmt->execute([
            'id' => $id,
            'name' => $name,
            'goal_value' => $goalValue,
            'exercise_id' => $exerciseId,
            'user_id' => $this->requireUserId(),
        ]);
    }

    public function addProgressLog(int $goalId, float $newValue): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            INSERT INTO goals_log (goal_id, user_id, new_value)
            VALUES (:goal_id, :user_id, :new_value)
        SQL);
        $stmt->execute([
            'goal_id' => $goalId,
            'user_id' => $this->requireUserId(),
            'new_value' => $newValue,
        ]);
    }

    public function archive(int $id): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            UPDATE goals
            SET archived_at = CURRENT_TIMESTAMP,
                retired_at = NULL
            WHERE id = :id
              AND user_id = :user_id
              AND archived_at IS NULL
              AND retired_at IS NULL
        SQL);
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->requireUserId(),
        ]);
    }

    public function unarchive(int $id): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            UPDATE goals
            SET archived_at = NULL
            WHERE id = :id
              AND user_id = :user_id
        SQL);
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->requireUserId(),
        ]);
    }

    public function retire(int $id): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            UPDATE goals
            SET retired_at = CURRENT_TIMESTAMP,
                archived_at = NULL
            WHERE id = :id
              AND user_id = :user_id
              AND archived_at IS NULL
              AND retired_at IS NULL
        SQL);
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->requireUserId(),
        ]);
    }

    public function unretire(int $id): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            UPDATE goals
            SET retired_at = NULL
            WHERE id = :id
              AND user_id = :user_id
        SQL);
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->requireUserId(),
        ]);
    }

    public function delete(int $id): void {
        $userId = $this->requireUserId();
        $this->pdo->beginTransaction();

        try {
            $deleteLogs = $this->pdo->prepare('DELETE FROM goals_log WHERE goal_id = :id AND user_id = :user_id');
            $deleteLogs->execute([
                'id' => $id,
                'user_id' => $userId,
            ]);

            $deleteGoal = $this->pdo->prepare('DELETE FROM goals WHERE id = :id AND user_id = :user_id');
            $deleteGoal->execute([
                'id' => $id,
                'user_id' => $userId,
            ]);

            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function logs(): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT
                gl.id,
                gl.goal_id,
                g.name AS goal_name,
                g.goal_value,
                g.archived_at,
                g.retired_at,
                gl.date_logged,
                gl.new_value
            FROM goals_log gl
            JOIN goals g
                ON g.id = gl.goal_id
                AND g.user_id = :user_id
            WHERE gl.user_id = :user_id
            ORDER BY gl.date_logged DESC, gl.id DESC
        SQL);
        $stmt->execute(['user_id' => $this->requireUserId()]);

        return $stmt->fetchAll();
    }

    private function requireUserId(): int {
        if ($this->userId === null) {
            throw new RuntimeException('GoalRepository requires an authenticated user id.');
        }

        return $this->userId;
    }
}
