<?php

namespace App\Services;

class TopCalculatorService
{
    const MAX_POD_DELAY = 30;
    const MAX_EPOD_DELAY = 30;
    const MAX_TOP = 45;

    /**
     * Calculate Term of Payment (TOP)
     */
    public function calculate(int $baselineTop, int $podLateDays, int $epodLateDays): int
    {
        // 1. Normalize negative values
        $podLateDays = max(0, $podLateDays);
        $epodLateDays = max(0, $epodLateDays);

        // 2. Apply individual caps
        $podDelay = min($podLateDays, self::MAX_POD_DELAY);
        $epodDelay = min($epodLateDays, self::MAX_EPOD_DELAY);

        // 3. Calculate penalty
        $penalty = $podDelay + $epodDelay;

        // 4. Add to baseline
        $totalTop = $baselineTop + $penalty;

        // 5. Final cap
        return min($totalTop, self::MAX_TOP);
    }
}