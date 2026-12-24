<?php

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Warehouse\Libraries\ProcessChemicalMassBalanceCalculator;

/**
 * @internal
 */
final class ProcessChemicalMassBalanceCalculatorTest extends CIUnitTestCase
{
    private ProcessChemicalMassBalanceCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new ProcessChemicalMassBalanceCalculator();
    }

    public function testCalculatesBalancedIssue(): void
    {
        $result = $this->calculator->calculate(18, 15.5, 1, 1.5, 0);

        $this->assertSame(0.0, $result['unreconciled']);
        $this->assertSame('balanced', $result['status']);
    }

    public function testPendingLossIsReservedButNotAccountedAsApprovedLoss(): void
    {
        $result = $this->calculator->calculate(18, 15.5, 1, 0.5, 0.25);

        $this->assertSame(1.0, $result['unreconciled']);
        $this->assertSame(0.75, $result['unreserved_unreconciled']);
        $this->assertSame('pending', $result['status']);
    }

    public function testDetectsOverReconciliation(): void
    {
        $result = $this->calculator->calculate(10, 8, 1.5, 1, 0);

        $this->assertSame(-0.5, $result['unreconciled']);
        $this->assertSame('over_reconciled', $result['status']);
    }

    public function testDetectsPendingLossAboveUnreconciledBalance(): void
    {
        $result = $this->calculator->calculate(10, 8, 1, 0, 2);

        $this->assertSame(1.0, $result['unreconciled']);
        $this->assertSame(-1.0, $result['unreserved_unreconciled']);
        $this->assertSame('invalid_pending_reservation', $result['status']);
    }

    public function testRejectsNegativeAndOverPrecisionQuantities(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator->calculate(10, -1, 0, 0, 0);
    }

    public function testRejectsMoreThanThreeDecimalPlaces(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calculator->calculate(1.0001, 0, 0, 0, 0);
    }
}
