<?php

declare(strict_types=1);

namespace App\MuscleGroup;

use PDO;
use RuntimeException;
use Throwable;

final class MuscleGroupCategoryRepository {
    public function __construct(
        private PDO $pdo,
        private ?int $userId = null,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function allWithMuscleGroups(): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT
                c.id,
                c.name,
                c.created_at,
                COALESCE(string_agg(mg.name, ', ' ORDER BY mg.name), '') AS muscle_groups,
                COUNT(mg.id) AS muscle_group_count
            FROM muscle_group_categories c
            LEFT JOIN muscle_group_category_memberships m
                ON m.category_id = c.id
                AND m.user_id = :user_id
            LEFT JOIN muscle_groups mg
                ON mg.id = m.muscle_group_id
                AND mg.user_id = :user_id
            WHERE c.user_id = :user_id
            GROUP BY c.id, c.name, c.created_at
            ORDER BY c.name
        SQL);
        $stmt->execute(['user_id' => $this->requireUserId()]);

        return $stmt->fetchAll();
    }

    /** @return ?array<string, mixed> */
    public function find(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT id, name, created_at FROM muscle_group_categories WHERE id = :id AND user_id = :user_id');
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->requireUserId(),
        ]);
        $category = $stmt->fetch();

        return $category === false ? null : $category;
    }

    public function nameExists(string $name, ?int $ignoreId = null): bool {
        $params = [
            'name' => $name,
            'user_id' => $this->requireUserId(),
        ];

        $sql = <<<'SQL'
            SELECT EXISTS(
                SELECT 1
                FROM muscle_group_categories
                WHERE user_id = :user_id
                  AND lower(name) = lower(:name)
        SQL;

        if ($ignoreId !== null) {
            $sql .= ' AND id <> :ignore_id';
            $params['ignore_id'] = $ignoreId;
        }

        $sql .= ')';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (bool) $stmt->fetchColumn();
    }

    /** @param int[] $muscleGroupIds */
    public function create(string $name, array $muscleGroupIds): void {
        $userId = $this->requireUserId();
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare('INSERT INTO muscle_group_categories (name, user_id) VALUES (:name, :user_id) RETURNING id');
            $stmt->execute([
                'name' => $name,
                'user_id' => $userId,
            ]);

            $categoryId = (int) $stmt->fetchColumn();
            $this->syncMemberships($categoryId, $muscleGroupIds, $userId);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @param int[] $muscleGroupIds */
    public function update(int $id, string $name, array $muscleGroupIds): void {
        $userId = $this->requireUserId();
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(<<<'SQL'
                UPDATE muscle_group_categories
                SET name = :name
                WHERE id = :id
                  AND user_id = :user_id
            SQL);
            $stmt->execute([
                'id' => $id,
                'name' => $name,
                'user_id' => $userId,
            ]);

            $this->syncMemberships($id, $muscleGroupIds, $userId);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $id): void {
        $stmt = $this->pdo->prepare('DELETE FROM muscle_group_categories WHERE id = :id AND user_id = :user_id');
        $stmt->execute([
            'id' => $id,
            'user_id' => $this->requireUserId(),
        ]);
    }

    /** @return int[] */
    public function muscleGroupIds(int $categoryId): array {
        $stmt = $this->pdo->prepare(<<<'SQL'
            SELECT muscle_group_id
            FROM muscle_group_category_memberships
            WHERE category_id = :category_id
              AND user_id = :user_id
            ORDER BY muscle_group_id
        SQL);
        $stmt->execute([
            'category_id' => $categoryId,
            'user_id' => $this->requireUserId(),
        ]);

        return array_map('intval', array_column($stmt->fetchAll(), 'muscle_group_id'));
    }

    /** @param int[] $muscleGroupIds */
    private function syncMemberships(int $categoryId, array $muscleGroupIds, int $userId): void {
        $this->pdo->prepare('DELETE FROM muscle_group_category_memberships WHERE category_id = :category_id AND user_id = :user_id')
            ->execute([
                'category_id' => $categoryId,
                'user_id' => $userId,
            ]);

        if ($muscleGroupIds === []) {
            return;
        }

        $stmt = $this->pdo->prepare(<<<'SQL'
            INSERT INTO muscle_group_category_memberships (muscle_group_id, category_id, user_id)
            VALUES (:muscle_group_id, :category_id, :user_id)
            ON CONFLICT (muscle_group_id, category_id) DO NOTHING
        SQL);

        foreach ($muscleGroupIds as $muscleGroupId) {
            $stmt->execute([
                'muscle_group_id' => $muscleGroupId,
                'category_id' => $categoryId,
                'user_id' => $userId,
            ]);
        }
    }

    private function requireUserId(): int {
        if ($this->userId === null) {
            throw new RuntimeException('MuscleGroupCategoryRepository requires an authenticated user id.');
        }

        return $this->userId;
    }
}
