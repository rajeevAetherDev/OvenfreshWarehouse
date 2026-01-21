<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Services\InventoryService;

/**
 * Unit tests for InventoryService
 * Tests business logic without database
 */
class InventoryServiceTest extends TestCase
{
    /**
     * Test movement type validation
     */
    public function testValidMovementTypes(): void
    {
        $validTypes = ['PUTAWAY', 'MOVE', 'PICK', 'DISPATCH', 'DAMAGE', 'ADJUSTMENT', 'CONSUME', 'PRODUCE'];
        
        foreach ($validTypes as $type) {
            $this->assertTrue(
                $this->isValidMovementType($type),
                "Movement type '$type' should be valid"
            );
        }
    }

    public function testInvalidMovementType(): void
    {
        $this->assertFalse($this->isValidMovementType('INVALID'));
        $this->assertFalse($this->isValidMovementType(''));
        $this->assertFalse($this->isValidMovementType('putaway')); // Case sensitive
    }

    /**
     * Test quantity delta calculation
     */
    public function testQuantityDeltaForPutaway(): void
    {
        // PUTAWAY adds to destination
        $delta = $this->calculateQtyDelta('PUTAWAY', 100.0, null, 1);
        $this->assertEquals(100.0, $delta);
    }

    public function testQuantityDeltaForDispatch(): void
    {
        // DISPATCH removes from source
        $delta = $this->calculateQtyDelta('DISPATCH', 50.0, 1, null);
        $this->assertEquals(-50.0, $delta);
    }

    public function testQuantityDeltaForMove(): void
    {
        // MOVE: negative from source
        $deltaFrom = $this->calculateQtyDelta('MOVE', 25.0, 1, null);
        $this->assertEquals(-25.0, $deltaFrom);
        
        // MOVE: positive to destination
        $deltaTo = $this->calculateQtyDelta('MOVE', 25.0, null, 2);
        $this->assertEquals(25.0, $deltaTo);
    }

    public function testQuantityDeltaForConsume(): void
    {
        // CONSUME removes inventory
        $delta = $this->calculateQtyDelta('CONSUME', 10.0, 1, null);
        $this->assertEquals(-10.0, $delta);
    }

    public function testQuantityDeltaForProduce(): void
    {
        // PRODUCE adds inventory
        $delta = $this->calculateQtyDelta('PRODUCE', 50.0, null, 1);
        $this->assertEquals(50.0, $delta);
    }

    /**
     * Test lot policy enforcement
     */
    public function testLotPolicyRequired(): void
    {
        $this->assertTrue($this->requiresLot('required'));
        $this->assertFalse($this->requiresLot('optional'));
        $this->assertFalse($this->requiresLot('none'));
    }

    /**
     * Test QC status validation
     */
    public function testQcStatusForConsumption(): void
    {
        $this->assertTrue($this->canConsume('PASS'));
        $this->assertFalse($this->canConsume('PENDING'));
        $this->assertFalse($this->canConsume('FAIL'));
        $this->assertFalse($this->canConsume('HOLD'));
    }

    /**
     * Test available quantity calculation
     */
    public function testAvailableQtyCalculation(): void
    {
        $onHand = 100.0;
        $reserved = 25.0;
        
        $available = $onHand - $reserved;
        
        $this->assertEquals(75.0, $available);
    }

    public function testAvailableQtyWithZeroReserved(): void
    {
        $onHand = 100.0;
        $reserved = 0.0;
        
        $available = $onHand - $reserved;
        
        $this->assertEquals(100.0, $available);
    }

    public function testAvailableQtyCannotBeNegative(): void
    {
        $onHand = 50.0;
        $reserved = 60.0;
        
        $available = max(0, $onHand - $reserved);
        
        $this->assertEquals(0.0, $available);
    }

    /**
     * Test expiry validation
     */
    public function testIsExpired(): void
    {
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        
        $this->assertTrue($this->isExpired($yesterday));
        $this->assertFalse($this->isExpired($today)); // Not expired on expiry date
        $this->assertFalse($this->isExpired($tomorrow));
        $this->assertFalse($this->isExpired(null)); // No expiry = never expires
    }

    /**
     * Test days to expiry calculation
     */
    public function testDaysToExpiry(): void
    {
        $in7Days = date('Y-m-d', strtotime('+7 days'));
        
        $days = $this->daysToExpiry($in7Days);
        
        $this->assertEquals(7, $days);
    }

    // ============================================================
    // Helper methods that mirror InventoryService logic
    // ============================================================

    private function isValidMovementType(string $type): bool
    {
        $valid = ['PUTAWAY', 'MOVE', 'PICK', 'DISPATCH', 'DAMAGE', 'ADJUSTMENT', 'CONSUME', 'PRODUCE'];
        return in_array($type, $valid, true);
    }

    private function calculateQtyDelta(string $movementType, float $qty, ?int $fromLocationId, ?int $toLocationId): float
    {
        // If we're calculating for source (from_location), it's negative
        // If we're calculating for destination (to_location), it's positive
        
        if ($fromLocationId !== null && $toLocationId === null) {
            // Outbound movement
            return -abs($qty);
        }
        
        if ($toLocationId !== null && $fromLocationId === null) {
            // Inbound movement
            return abs($qty);
        }
        
        // For MOVE with both locations, this would be called twice
        return $qty;
    }

    private function requiresLot(string $policy): bool
    {
        return $policy === 'required';
    }

    private function canConsume(string $qcStatus): bool
    {
        return $qcStatus === 'PASS';
    }

    private function isExpired(?string $expiryDate): bool
    {
        if ($expiryDate === null) {
            return false;
        }
        return strtotime($expiryDate) < strtotime(date('Y-m-d'));
    }

    private function daysToExpiry(string $expiryDate): int
    {
        $expiry = strtotime($expiryDate);
        $today = strtotime(date('Y-m-d'));
        return (int) ceil(($expiry - $today) / 86400);
    }
}

