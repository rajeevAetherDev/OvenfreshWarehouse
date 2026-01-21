<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Unit tests for input validation logic
 */
class ValidationTest extends TestCase
{
    /**
     * Test quantity validation
     */
    public function testValidQuantity(): void
    {
        $this->assertTrue($this->isValidQuantity(100.0));
        $this->assertTrue($this->isValidQuantity(0.0001)); // Minimum precision
        $this->assertTrue($this->isValidQuantity(999999.9999));
    }

    public function testInvalidQuantity(): void
    {
        $this->assertFalse($this->isValidQuantity(0));
        $this->assertFalse($this->isValidQuantity(-1));
        $this->assertFalse($this->isValidQuantity(-0.001));
    }

    /**
     * Test barcode format validation
     */
    public function testValidBarcodeFormats(): void
    {
        // System-generated barcodes
        $this->assertTrue($this->isValidBarcode('OF20240120000001'));
        $this->assertTrue($this->isValidBarcode('GRN2024012000001'));
        $this->assertTrue($this->isValidBarcode('BATCH2024012000001'));
        
        // External barcodes
        $this->assertTrue($this->isValidBarcode('ABC123'));
        $this->assertTrue($this->isValidBarcode('12345678'));
    }

    public function testInvalidBarcodes(): void
    {
        $this->assertFalse($this->isValidBarcode(''));
        $this->assertFalse($this->isValidBarcode('   '));
        $this->assertFalse($this->isValidBarcode(str_repeat('A', 101))); // Too long
    }

    /**
     * Test location rule validation
     */
    public function testLocationRuleAllow(): void
    {
        $rules = [
            ['rule_type' => 'ALLOW', 'category_id' => 1, 'item_id' => null],
            ['rule_type' => 'ALLOW', 'category_id' => 2, 'item_id' => null],
        ];
        
        // Category 1 allowed
        $this->assertTrue($this->checkLocationRules($rules, 1, null));
        
        // Category 3 not allowed (ALLOW rules exist but don't include category 3)
        $this->assertFalse($this->checkLocationRules($rules, 3, null));
    }

    public function testLocationRuleDeny(): void
    {
        $rules = [
            ['rule_type' => 'DENY', 'category_id' => 5, 'item_id' => null],
        ];
        
        // Category 5 explicitly denied
        $this->assertFalse($this->checkLocationRules($rules, 5, null));
        
        // Category 1 allowed (no deny rule)
        $this->assertTrue($this->checkLocationRules($rules, 1, null));
    }

    public function testLocationRuleItemOverridesCategory(): void
    {
        $rules = [
            ['rule_type' => 'DENY', 'category_id' => 1, 'item_id' => null],
            ['rule_type' => 'ALLOW', 'category_id' => null, 'item_id' => 100],
        ];
        
        // Item 100 explicitly allowed even though category denied
        $this->assertTrue($this->checkLocationRules($rules, 1, 100));
        
        // Other items in category 1 denied
        $this->assertFalse($this->checkLocationRules($rules, 1, 101));
    }

    public function testNoRulesAllowsAll(): void
    {
        $rules = [];
        
        $this->assertTrue($this->checkLocationRules($rules, 1, 100));
        $this->assertTrue($this->checkLocationRules($rules, 999, 999));
    }

    /**
     * Test date validation
     */
    public function testValidDateFormats(): void
    {
        $this->assertTrue($this->isValidDate('2024-01-20'));
        $this->assertTrue($this->isValidDate('2025-12-31'));
    }

    public function testInvalidDateFormats(): void
    {
        $this->assertFalse($this->isValidDate('01-20-2024')); // Wrong format
        $this->assertFalse($this->isValidDate('2024/01/20')); // Wrong separator
        $this->assertFalse($this->isValidDate('2024-13-01')); // Invalid month
        $this->assertFalse($this->isValidDate('2024-02-30')); // Invalid day
        $this->assertFalse($this->isValidDate(''));
    }

    /**
     * Test username validation
     */
    public function testValidUsernames(): void
    {
        $this->assertTrue($this->isValidUsername('admin'));
        $this->assertTrue($this->isValidUsername('user123'));
        $this->assertTrue($this->isValidUsername('john_doe'));
    }

    public function testInvalidUsernames(): void
    {
        $this->assertFalse($this->isValidUsername('')); // Empty
        $this->assertFalse($this->isValidUsername('ab')); // Too short
        $this->assertFalse($this->isValidUsername(str_repeat('a', 51))); // Too long
        $this->assertFalse($this->isValidUsername('user name')); // Space
        $this->assertFalse($this->isValidUsername('user@name')); // Special char
    }

    /**
     * Test UOM validation
     */
    public function testValidUoms(): void
    {
        $validUoms = ['KG', 'G', 'L', 'ML', 'EA', 'PCS', 'BOX', 'CASE'];
        
        foreach ($validUoms as $uom) {
            $this->assertTrue(
                $this->isValidUom($uom),
                "UOM '$uom' should be valid"
            );
        }
    }

    public function testInvalidUoms(): void
    {
        $this->assertFalse($this->isValidUom(''));
        $this->assertFalse($this->isValidUom('INVALID'));
        $this->assertFalse($this->isValidUom('kg')); // Case sensitive
    }

    /**
     * Test role validation
     */
    public function testValidRoles(): void
    {
        $this->assertTrue($this->isValidRole('admin'));
        $this->assertTrue($this->isValidRole('supervisor'));
        $this->assertTrue($this->isValidRole('operator'));
        $this->assertTrue($this->isValidRole('viewer'));
    }

    public function testInvalidRoles(): void
    {
        $this->assertFalse($this->isValidRole(''));
        $this->assertFalse($this->isValidRole('superadmin'));
        $this->assertFalse($this->isValidRole('ADMIN')); // Case sensitive
    }

    /**
     * Test role hierarchy
     */
    public function testRoleHierarchy(): void
    {
        // Admin can do everything
        $this->assertTrue($this->hasPermission('admin', 'admin'));
        $this->assertTrue($this->hasPermission('admin', 'supervisor'));
        $this->assertTrue($this->hasPermission('admin', 'operator'));
        $this->assertTrue($this->hasPermission('admin', 'viewer'));
        
        // Supervisor
        $this->assertFalse($this->hasPermission('supervisor', 'admin'));
        $this->assertTrue($this->hasPermission('supervisor', 'supervisor'));
        $this->assertTrue($this->hasPermission('supervisor', 'operator'));
        $this->assertTrue($this->hasPermission('supervisor', 'viewer'));
        
        // Operator
        $this->assertFalse($this->hasPermission('operator', 'admin'));
        $this->assertFalse($this->hasPermission('operator', 'supervisor'));
        $this->assertTrue($this->hasPermission('operator', 'operator'));
        $this->assertTrue($this->hasPermission('operator', 'viewer'));
        
        // Viewer
        $this->assertFalse($this->hasPermission('viewer', 'admin'));
        $this->assertFalse($this->hasPermission('viewer', 'supervisor'));
        $this->assertFalse($this->hasPermission('viewer', 'operator'));
        $this->assertTrue($this->hasPermission('viewer', 'viewer'));
    }

    // ============================================================
    // Helper validation methods
    // ============================================================

    private function isValidQuantity($qty): bool
    {
        return is_numeric($qty) && $qty > 0;
    }

    private function isValidBarcode(string $barcode): bool
    {
        $barcode = trim($barcode);
        return strlen($barcode) > 0 && strlen($barcode) <= 100;
    }

    private function checkLocationRules(array $rules, int $categoryId, ?int $itemId): bool
    {
        if (empty($rules)) {
            return true; // No rules = allow all
        }
        
        // Check item-specific rules first
        if ($itemId !== null) {
            foreach ($rules as $rule) {
                if ($rule['item_id'] === $itemId) {
                    return $rule['rule_type'] === 'ALLOW';
                }
            }
        }
        
        // Check category rules
        $hasAllowRules = false;
        foreach ($rules as $rule) {
            if ($rule['rule_type'] === 'ALLOW' && $rule['item_id'] === null) {
                $hasAllowRules = true;
                if ($rule['category_id'] === $categoryId) {
                    return true;
                }
            }
            if ($rule['rule_type'] === 'DENY' && $rule['category_id'] === $categoryId && $rule['item_id'] === null) {
                return false;
            }
        }
        
        // If ALLOW rules exist but category not in them, deny
        if ($hasAllowRules) {
            return false;
        }
        
        return true;
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        
        $parts = explode('-', $date);
        return checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]);
    }

    private function isValidUsername(string $username): bool
    {
        return preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username) === 1;
    }

    private function isValidUom(string $uom): bool
    {
        $valid = ['KG', 'G', 'L', 'ML', 'EA', 'PCS', 'BOX', 'CASE'];
        return in_array($uom, $valid, true);
    }

    private function isValidRole(string $role): bool
    {
        $valid = ['admin', 'supervisor', 'operator', 'viewer'];
        return in_array($role, $valid, true);
    }

    private function hasPermission(string $userRole, string $requiredRole): bool
    {
        $hierarchy = ['admin' => 4, 'supervisor' => 3, 'operator' => 2, 'viewer' => 1];
        return ($hierarchy[$userRole] ?? 0) >= ($hierarchy[$requiredRole] ?? 0);
    }
}

