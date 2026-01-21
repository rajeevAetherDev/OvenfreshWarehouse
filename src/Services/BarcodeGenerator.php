<?php
/**
 * OvenFresh MMS - Barcode Generator Service
 * Format: {PREFIX}{YYYYMMDD}{NNNNN} - e.g., OF2024012000001
 * PHP 7.4 Compatible
 */

declare(strict_types=1);

namespace OvenFresh\Services;

use OvenFresh\Db\Database;

class BarcodeGenerator
{
    private string $prefix;
    private string $dateFormat;

    public function __construct()
    {
        $config = \Config::barcode();
        $this->prefix = $config['prefix'];
        $this->dateFormat = $config['date_format'];
    }

    /**
     * Generate a new unique barcode
     * Format: {PREFIX}{YYYYMMDD}{NNNNN}
     */
    public function generate(?string $customPrefix = null): string
    {
        $prefix = $customPrefix ?? $this->prefix;
        $dateStr = date($this->dateFormat);
        $fullPrefix = $prefix . $dateStr;

        // Get and increment sequence atomically
        $sequence = $this->getNextSequence($fullPrefix);

        // Format: PREFIX + DATE + 5-digit sequence
        return $fullPrefix . str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Generate multiple barcodes at once
     */
    public function generateBatch(int $count, ?string $customPrefix = null): array
    {
        $barcodes = [];
        $prefix = $customPrefix ?? $this->prefix;
        $dateStr = date($this->dateFormat);
        $fullPrefix = $prefix . $dateStr;

        // Get starting sequence
        $startSeq = $this->getNextSequence($fullPrefix, $count);

        for ($i = 0; $i < $count; $i++) {
            $seq = $startSeq - $count + $i + 1;
            $barcodes[] = $fullPrefix . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
        }

        return $barcodes;
    }

    /**
     * Get next sequence number atomically
     */
    private function getNextSequence(string $prefix, int $increment = 1): int
    {
        $pdo = Database::getInstance();
        
        // Use INSERT ... ON DUPLICATE KEY UPDATE for atomic increment
        $sql = "INSERT INTO barcode_sequences (prefix, current_seq, updated_at) 
                VALUES (?, ?, NOW()) 
                ON DUPLICATE KEY UPDATE 
                    current_seq = current_seq + ?, 
                    updated_at = NOW()";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$prefix, $increment, $increment]);

        // Get current value
        $result = Database::queryScalar(
            'SELECT current_seq FROM barcode_sequences WHERE prefix = ?',
            [$prefix]
        );

        return (int) $result;
    }

    /**
     * Validate barcode format
     */
    public function validate(string $barcode): bool
    {
        // Expected format: 2-char prefix + 8-digit date + 5-digit sequence = 15 chars
        // Allow flexibility for different prefix lengths
        if (strlen($barcode) < 13) {
            return false;
        }

        // Check if barcode exists in lots table
        $exists = Database::queryScalar(
            'SELECT COUNT(*) FROM lots WHERE barcode = ?',
            [$barcode]
        );

        return (int) $exists > 0;
    }

    /**
     * Parse barcode components
     */
    public function parse(string $barcode): ?array
    {
        // Try to match our format
        if (preg_match('/^([A-Z]{2})(\d{8})(\d{5})$/', $barcode, $matches)) {
            return [
                'prefix' => $matches[1],
                'date' => $matches[2],
                'sequence' => (int) $matches[3],
                'formatted_date' => substr($matches[2], 0, 4) . '-' . 
                                   substr($matches[2], 4, 2) . '-' . 
                                   substr($matches[2], 6, 2),
            ];
        }

        return null;
    }

    /**
     * Generate GRN number
     */
    public function generateGrnNumber(): string
    {
        return $this->generate('GRN');
    }

    /**
     * Generate picking assignment number
     */
    public function generatePickingNumber(): string
    {
        return $this->generate('PK');
    }

    /**
     * Generate production batch ID
     */
    public function generateBatchId(): string
    {
        return $this->generate('BATCH');
    }
}

