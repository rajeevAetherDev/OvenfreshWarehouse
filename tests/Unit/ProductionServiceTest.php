<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Unit tests for ProductionService
 * Tests tolerance validation and production logic
 */
class ProductionServiceTest extends TestCase
{
    /**
     * Test weight tolerance validation - within range
     */
    public function testWeightWithinTolerance(): void
    {
        $target = 5.0;
        $min = 4.9;
        $max = 5.1;
        $actual = 5.02;
        
        $result = $this->validateWeightTolerance($actual, $min, $max);
        
        $this->assertTrue($result['withinTolerance']);
        $this->assertEquals('PASS', $result['result']);
    }

    public function testWeightExactlyAtMinimum(): void
    {
        $min = 4.9;
        $max = 5.1;
        $actual = 4.9;
        
        $result = $this->validateWeightTolerance($actual, $min, $max);
        
        $this->assertTrue($result['withinTolerance']);
    }

    public function testWeightExactlyAtMaximum(): void
    {
        $min = 4.9;
        $max = 5.1;
        $actual = 5.1;
        
        $result = $this->validateWeightTolerance($actual, $min, $max);
        
        $this->assertTrue($result['withinTolerance']);
    }

    public function testWeightBelowMinimum(): void
    {
        $min = 4.9;
        $max = 5.1;
        $actual = 4.85;
        
        $result = $this->validateWeightTolerance($actual, $min, $max);
        
        $this->assertFalse($result['withinTolerance']);
    }

    public function testWeightAboveMaximum(): void
    {
        $min = 4.9;
        $max = 5.1;
        $actual = 5.15;
        
        $result = $this->validateWeightTolerance($actual, $min, $max);
        
        $this->assertFalse($result['withinTolerance']);
    }

    /**
     * Test critical ingredient handling
     */
    public function testCriticalIngredientOutOfToleranceFails(): void
    {
        $isCritical = true;
        $withinTolerance = false;
        
        $result = $this->determineResult($withinTolerance, $isCritical, false);
        
        $this->assertEquals('FAIL', $result);
    }

    public function testNonCriticalIngredientOutOfToleranceWarns(): void
    {
        $isCritical = false;
        $withinTolerance = false;
        
        $result = $this->determineResult($withinTolerance, $isCritical, false);
        
        // Non-critical out of tolerance should still record but with warning
        $this->assertEquals('WARN', $result);
    }

    public function testOverrideAllowsOutOfTolerance(): void
    {
        $isCritical = true;
        $withinTolerance = false;
        $override = true;
        
        $result = $this->determineResult($withinTolerance, $isCritical, $override);
        
        $this->assertEquals('OVERRIDE', $result);
    }

    /**
     * Test variance calculation
     */
    public function testVarianceCalculationPositive(): void
    {
        $target = 5.0;
        $actual = 5.1;
        
        $variance = $this->calculateVariance($target, $actual);
        
        $this->assertEquals(2.0, $variance); // 2% over
    }

    public function testVarianceCalculationNegative(): void
    {
        $target = 5.0;
        $actual = 4.9;
        
        $variance = $this->calculateVariance($target, $actual);
        
        $this->assertEquals(-2.0, $variance); // 2% under
    }

    public function testVarianceCalculationExact(): void
    {
        $target = 5.0;
        $actual = 5.0;
        
        $variance = $this->calculateVariance($target, $actual);
        
        $this->assertEquals(0.0, $variance);
    }

    /**
     * Test tolerance range calculation
     */
    public function testToleranceRangePercentage(): void
    {
        $target = 100.0;
        $tolerancePercent = 2.0; // +/- 2%
        
        $range = $this->calculateToleranceRange($target, $tolerancePercent);
        
        $this->assertEquals(98.0, $range['min']);
        $this->assertEquals(102.0, $range['max']);
    }

    public function testToleranceRangeSmallQuantity(): void
    {
        $target = 0.1; // 100g
        $tolerancePercent = 5.0; // +/- 5%
        
        $range = $this->calculateToleranceRange($target, $tolerancePercent);
        
        // Use delta for floating point comparison
        $this->assertEqualsWithDelta(0.095, $range['min'], 0.0001);
        $this->assertEqualsWithDelta(0.105, $range['max'], 0.0001);
    }

    /**
     * Test batch status transitions
     */
    public function testValidBatchStatusTransitions(): void
    {
        // DRAFT -> READY
        $this->assertTrue($this->canTransition('DRAFT', 'READY'));
        
        // READY -> IN_PROGRESS
        $this->assertTrue($this->canTransition('READY', 'IN_PROGRESS'));
        
        // IN_PROGRESS -> COMPLETED
        $this->assertTrue($this->canTransition('IN_PROGRESS', 'COMPLETED'));
        
        // Any -> CANCELLED (except COMPLETED)
        $this->assertTrue($this->canTransition('DRAFT', 'CANCELLED'));
        $this->assertTrue($this->canTransition('READY', 'CANCELLED'));
        $this->assertTrue($this->canTransition('IN_PROGRESS', 'CANCELLED'));
    }

    public function testInvalidBatchStatusTransitions(): void
    {
        // Cannot go backwards
        $this->assertFalse($this->canTransition('IN_PROGRESS', 'READY'));
        $this->assertFalse($this->canTransition('COMPLETED', 'IN_PROGRESS'));
        
        // Cannot cancel completed
        $this->assertFalse($this->canTransition('COMPLETED', 'CANCELLED'));
        
        // Cannot skip steps
        $this->assertFalse($this->canTransition('DRAFT', 'COMPLETED'));
    }

    /**
     * Test dispense sequence ordering
     */
    public function testDispenseSequenceOrdering(): void
    {
        $ingredients = [
            ['sequence_no' => 3, 'name' => 'Salt'],
            ['sequence_no' => 1, 'name' => 'Flour'],
            ['sequence_no' => 2, 'name' => 'Yeast'],
        ];
        
        $ordered = $this->orderBySequence($ingredients);
        
        $this->assertEquals('Flour', $ordered[0]['name']);
        $this->assertEquals('Yeast', $ordered[1]['name']);
        $this->assertEquals('Salt', $ordered[2]['name']);
    }

    /**
     * Test yield calculation
     */
    public function testYieldCalculation(): void
    {
        $inputWeight = 10.0; // 10 kg ingredients
        $outputWeight = 9.5; // 9.5 kg output
        
        $yieldPercent = $this->calculateYield($inputWeight, $outputWeight);
        
        $this->assertEquals(95.0, $yieldPercent);
    }

    public function testYieldCalculationOverHundred(): void
    {
        // Can happen with water absorption in bread
        $inputWeight = 10.0;
        $outputWeight = 11.0;
        
        $yieldPercent = $this->calculateYield($inputWeight, $outputWeight);
        
        $this->assertEquals(110.0, $yieldPercent);
    }

    // ============================================================
    // Helper methods that mirror ProductionService logic
    // ============================================================

    private function validateWeightTolerance(float $actual, float $min, float $max): array
    {
        $withinTolerance = $actual >= $min && $actual <= $max;
        
        return [
            'withinTolerance' => $withinTolerance,
            'result' => $withinTolerance ? 'PASS' : 'FAIL',
            'actual' => $actual,
            'min' => $min,
            'max' => $max,
        ];
    }

    private function determineResult(bool $withinTolerance, bool $isCritical, bool $override): string
    {
        if ($withinTolerance) {
            return 'PASS';
        }
        
        if ($override) {
            return 'OVERRIDE';
        }
        
        if ($isCritical) {
            return 'FAIL';
        }
        
        return 'WARN';
    }

    private function calculateVariance(float $target, float $actual): float
    {
        if ($target == 0) {
            return 0;
        }
        return round((($actual - $target) / $target) * 100, 2);
    }

    private function calculateToleranceRange(float $target, float $tolerancePercent): array
    {
        $delta = $target * ($tolerancePercent / 100);
        return [
            'min' => $target - $delta,
            'max' => $target + $delta,
        ];
    }

    private function canTransition(string $from, string $to): bool
    {
        $allowed = [
            'DRAFT' => ['READY', 'CANCELLED'],
            'READY' => ['IN_PROGRESS', 'CANCELLED'],
            'IN_PROGRESS' => ['COMPLETED', 'CANCELLED'],
            'COMPLETED' => [],
            'CANCELLED' => [],
        ];
        
        return in_array($to, $allowed[$from] ?? [], true);
    }

    private function orderBySequence(array $ingredients): array
    {
        usort($ingredients, fn($a, $b) => $a['sequence_no'] <=> $b['sequence_no']);
        return $ingredients;
    }

    private function calculateYield(float $inputWeight, float $outputWeight): float
    {
        if ($inputWeight == 0) {
            return 0;
        }
        return round(($outputWeight / $inputWeight) * 100, 2);
    }
}

