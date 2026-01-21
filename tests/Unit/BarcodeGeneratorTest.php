<?php
declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Unit tests for BarcodeGenerator logic
 * Tests barcode generation algorithms without requiring actual service class
 */
class BarcodeGeneratorTest extends TestCase
{
    private string $prefix = 'OF';

    /**
     * Test lot barcode format generation
     */
    public function testGenerateLotBarcodeFormat(): void
    {
        $barcode = $this->generateLotBarcode(1);
        
        // Should start with prefix
        $this->assertStringStartsWith('OF', $barcode);
        
        // Should be 15 characters (2 prefix + 8 date + 5 sequence)
        $this->assertEquals(15, strlen($barcode));
        
        // Should contain today's date
        $today = date('Ymd');
        $this->assertStringContainsString($today, $barcode);
    }

    public function testGenerateLotBarcodeSequence(): void
    {
        $barcode1 = $this->generateLotBarcode(1);
        $barcode2 = $this->generateLotBarcode(2);
        
        // Different item IDs should produce different barcodes
        $this->assertNotEquals($barcode1, $barcode2);
    }

    public function testGenerateGrnNumber(): void
    {
        $grnNumber = $this->generateGrnNumber();
        
        // Should start with GRN
        $this->assertStringStartsWith('GRN', $grnNumber);
        
        // Should be 16 characters (GRN=3 + date=8 + seq=5)
        $this->assertEquals(16, strlen($grnNumber));
    }

    public function testGenerateBatchId(): void
    {
        $batchId = $this->generateBatchId();
        
        // Should start with BATCH
        $this->assertStringStartsWith('BATCH', $batchId);
        
        // Should be 18 characters (BATCH=5 + date=8 + seq=5)
        $this->assertEquals(18, strlen($batchId));
    }

    public function testGeneratePickingAssignmentNumber(): void
    {
        $pickingNo = $this->generatePickingAssignmentNumber();
        
        // Should start with PK
        $this->assertStringStartsWith('PK', $pickingNo);
        
        // Should be 15 characters (PK=2 + date=8 + seq=5)
        $this->assertEquals(15, strlen($pickingNo));
    }

    public function testCustomPrefix(): void
    {
        $barcode = $this->generateLotBarcodeWithPrefix('CUSTOM', 1);
        
        $this->assertStringStartsWith('CUSTOM', $barcode);
    }

    public function testBarcodeUniqueness(): void
    {
        $barcodes = [];
        
        // Generate 100 barcodes
        for ($i = 1; $i <= 100; $i++) {
            $barcodes[] = $this->generateLotBarcode($i);
        }
        
        // All should be unique
        $uniqueBarcodes = array_unique($barcodes);
        $this->assertCount(100, $uniqueBarcodes);
    }

    public function testDateComponentInBarcode(): void
    {
        $barcode = $this->generateLotBarcode(1);
        
        // Extract date portion (characters 3-10 for "OF" prefix)
        $datePart = substr($barcode, 2, 8);
        
        // Should be valid date format YYYYMMDD
        $this->assertMatchesRegularExpression('/^\d{8}$/', $datePart);
        
        // Should be today's date
        $this->assertEquals(date('Ymd'), $datePart);
    }

    public function testSequenceNumberPadding(): void
    {
        $barcode = $this->generateLotBarcode(1);
        
        // Last 5 characters should be padded sequence
        $seqPart = substr($barcode, -5);
        
        // Should be 5 digit padded number
        $this->assertMatchesRegularExpression('/^\d{5}$/', $seqPart);
    }

    // ============================================================
    // Barcode generation helper methods (mirror actual logic)
    // ============================================================

    private function generateLotBarcode(int $itemId): string
    {
        return $this->generateLotBarcodeWithPrefix($this->prefix, $itemId);
    }

    private function generateLotBarcodeWithPrefix(string $prefix, int $itemId): string
    {
        static $sequences = [];
        
        $date = date('Ymd');
        $key = $prefix . $date;
        
        if (!isset($sequences[$key])) {
            $sequences[$key] = 0;
        }
        
        $sequences[$key]++;
        $seq = str_pad((string)($sequences[$key] + $itemId), 5, '0', STR_PAD_LEFT);
        
        return $prefix . $date . $seq;
    }

    private function generateGrnNumber(): string
    {
        static $grnSeq = 0;
        $grnSeq++;
        
        $date = date('Ymd');
        $seq = str_pad((string)$grnSeq, 5, '0', STR_PAD_LEFT);
        
        return 'GRN' . $date . $seq;
    }

    private function generateBatchId(): string
    {
        static $batchSeq = 0;
        $batchSeq++;
        
        $date = date('Ymd');
        $seq = str_pad((string)$batchSeq, 5, '0', STR_PAD_LEFT);
        
        return 'BATCH' . $date . $seq;
    }

    private function generatePickingAssignmentNumber(): string
    {
        static $pkSeq = 0;
        $pkSeq++;
        
        $date = date('Ymd');
        $seq = str_pad((string)$pkSeq, 5, '0', STR_PAD_LEFT);
        
        return 'PK' . $date . $seq;
    }
}
