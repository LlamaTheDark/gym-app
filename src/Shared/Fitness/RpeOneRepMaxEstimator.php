<?php

declare(strict_types=1);

namespace App\Shared\Fitness;

use InvalidArgumentException;

final class RpeOneRepMaxEstimator {
    /**
     * Keys are RPE values. Array indices are zero-based reps minus one.
     * Values are the percentage of estimated one-rep max represented by the lift.
     *
     * @var array<string, array<int, int>>
     */
    private const RPE_TABLE = [
        '10' => [100, 96, 92, 89, 86, 84, 81, 79, 76, 74],
        '9.5' => [98, 94, 91, 88, 85, 82, 80, 77, 75, 72],
        '9' => [96, 92, 89, 86, 84, 81, 79, 76, 74, 71],
        '8.5' => [94, 91, 88, 85, 82, 80, 77, 75, 72, 69],
        '8' => [92, 89, 86, 84, 81, 79, 76, 74, 71, 68],
        '7.5' => [91, 88, 85, 82, 80, 77, 75, 72, 69, 67],
        '7' => [89, 86, 84, 81, 79, 76, 74, 71, 68, 65],
        '6.5' => [88, 85, 82, 80, 77, 75, 72, 69, 67, 64],
    ];

    /** @return string[] */
    public function supportedRpes(): array {
        return array_keys(self::RPE_TABLE);
    }

    public function canEstimate(float $weight, int $reps, float $rpe): bool {
        return $weight > 0
            && $reps >= 1
            && $reps <= 10
            && array_key_exists($this->rpeKey($rpe), self::RPE_TABLE);
    }

    public function estimate(float $weight, int $reps, float $rpe): float {
        if (!$this->canEstimate($weight, $reps, $rpe)) {
            throw new InvalidArgumentException('Unsupported weight, reps, or RPE for one-rep-max estimate.');
        }

        $percentage = self::RPE_TABLE[$this->rpeKey($rpe)][$reps - 1];
        return $weight / ($percentage / 100);
    }

    public function roundToNearestFive(float $value): int {
        return (int) round($value / 5) * 5;
    }

    private function rpeKey(float $rpe): string {
        return rtrim(rtrim(number_format($rpe, 1, '.', ''), '0'), '.');
    }
}
