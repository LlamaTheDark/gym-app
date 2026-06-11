<?php

declare(strict_types=1);

namespace App\Exercise;

use PDO;

final class ExerciseRepository {
    public function __construct(private PDO $pdo) {}

    /** @return array<int, array<string, mixed>> */
    public function all(): array {
        $stmt = $this->pdo->query('SELECT id, name FROM exercises ORDER BY name');
        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function allWithMuscleGroups(): array {
        $stmt = $this->pdo->query(<<<'SQL'
            SELECT
                e.id,
                e.name,
                COALESCE(string_agg(mg.name, ', ' ORDER BY mg.name), '') AS muscle_groups,
                COUNT(mg.id) AS muscle_group_count
            FROM exercises e
            LEFT JOIN groups_worked gw ON gw.exercise_id = e.id
            LEFT JOIN muscle_groups mg ON mg.id = gw.muscle_group_id
            GROUP BY e.id, e.name
            ORDER BY e.name
        SQL);

        return $stmt->fetchAll();
    }

    public function create(string $name): int {
        $stmt = $this->pdo->prepare('INSERT INTO exercises (name) VALUES (:name) RETURNING id');
        $stmt->execute(['name' => $name]);
        return (int) $stmt->fetchColumn();
    }

    /** @param int[] $muscleGroupIds */
    public function syncMuscleGroups(int $exerciseId, array $muscleGroupIds): void {
        $this->pdo->prepare('DELETE FROM groups_worked WHERE exercise_id = :exercise_id')
            ->execute(['exercise_id' => $exerciseId]);

        $stmt = $this->pdo->prepare(<<<'SQL'
            INSERT INTO groups_worked (exercise_id, muscle_group_id)
            VALUES (:exercise_id, :muscle_group_id)
            ON CONFLICT DO NOTHING
        SQL);

        foreach (array_unique($muscleGroupIds) as $muscleGroupId) {
            $stmt->execute([
                'exercise_id' => $exerciseId,
                'muscle_group_id' => $muscleGroupId,
            ]);
        }
    }

    public function exists(int $id): bool {
        $stmt = $this->pdo->prepare('SELECT EXISTS(SELECT 1 FROM exercises WHERE id = :id)');
        $stmt->execute(['id' => $id]);
        return (bool) $stmt->fetchColumn();
    }

    /** @param array{exercise_id:int, exercise_time:string, sets:int, reps:int, weight:?float, rpe:?int, note:?string} $data */
    public function addLog(array $data): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            INSERT INTO exercise_log (exercise_id, exercise_time, sets, reps, weight, rpe, note)
            VALUES (:exercise_id, :exercise_time, :sets, :reps, :weight, :rpe, :note)
        SQL);

        $stmt->execute($data);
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
                el.note
            FROM exercise_log el
            JOIN exercises e ON e.id = el.exercise_id
            WHERE el.id = :id
        SQL);

        $stmt->execute(['id' => $id]);
        $log = $stmt->fetch();

        return $log === false ? null : $log;
    }

    /** @param array{exercise_id:int, exercise_time:string, sets:int, reps:int, weight:?float, rpe:?int, note:?string} $data */
    public function updateLog(int $id, array $data): void {
        $stmt = $this->pdo->prepare(<<<'SQL'
            UPDATE exercise_log
            SET
                exercise_id = :exercise_id,
                exercise_time = :exercise_time,
                sets = :sets,
                reps = :reps,
                weight = :weight,
                rpe = :rpe,
                note = :note
            WHERE id = :id
        SQL);

        $stmt->execute([
            ...$data,
            'id' => $id,
        ]);
    }

    public function deleteLog(int $id): void {
        $stmt = $this->pdo->prepare('DELETE FROM exercise_log WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** @return array<int, array<string, mixed>> */
    public function logs(): array {
        $stmt = $this->pdo->query(<<<'SQL'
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
                el.note
            FROM exercise_log el
            JOIN exercises e ON e.id = el.exercise_id
            ORDER BY el.exercise_time DESC, el.id DESC
        SQL);

        return $stmt->fetchAll();
    }
}
