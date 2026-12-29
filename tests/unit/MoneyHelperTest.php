<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class MoneyHelperTest extends CIUnitTestCase
{
    public function testToCentsConvertsExactMajorUnits(): void
    {
        $this->assertSame(0, to_cents(0));
        $this->assertSame(100, to_cents(1));
        $this->assertSame(15050, to_cents(150.5));
        $this->assertSame(1999, to_cents('19.99'));
        $this->assertSame(125000, to_cents('1,250'));
        $this->assertSame(125050, to_cents('1,250.50'));
        $this->assertSame(-2599, to_cents('-25.99'));
        $this->assertSame(123500, to_cents(' 1,235.00 '));
    }

    public function testToCentsRoundsHalfUpBeyondTwoDecimals(): void
    {
        $this->assertSame(1001, to_cents('10.005'));
        $this->assertSame(1000, to_cents('10.004'));
        $this->assertSame(105, to_cents('1.049'));
        $this->assertSame(105, to_cents(1.05));
    }

    public function testToCentsAvoidsBinaryFloatDrift(): void
    {
        $this->assertSame(1999, to_cents(19.99));
        $this->assertSame(2999, to_cents(29.99));
        $this->assertSame(1000, to_cents(10.00));
        $this->assertSame(700, to_cents(7));
    }

    public function testToCentsRejectsInvalidInput(): void
    {
        $this->expectException(InvalidArgumentException::class);
        to_cents('not-a-number');
    }

    public function testToCentsRejectsNaN(): void
    {
        $this->expectException(InvalidArgumentException::class);
        to_cents(NAN);
    }

    public function testCentsToDecimalFormatsPlainDecimal(): void
    {
        $this->assertSame('0.00', cents_to_decimal(0));
        $this->assertSame('19.99', cents_to_decimal(1999));
        $this->assertSame('-0.75', cents_to_decimal(-75));
        $this->assertSame('1234567.08', cents_to_decimal(123456708));
    }

    public function testFormatMoneyFormatsCurrencyWithoutFloatingPoint(): void
    {
        $this->assertSame('฿0.00', format_money(0));
        $this->assertSame('฿1,250.50', format_money(125050));
        $this->assertSame('-฿25.99', format_money(-2599));
        $this->assertSame('1,250.50', format_money(125050, 'THB', false));
        $this->assertSame('$99.95', format_money(9995, 'USD'));
        $this->assertSame('€10.00', format_money(1000, 'EUR'));
        $this->assertSame('¥12.00', format_money(1200, 'JPY'));
        $this->assertSame('SGD 15.00', format_money(1500, 'SGD'));
    }

    public function testCalculateTaxCentsUsesIntegerHalfUpRounding(): void
    {
        $this->assertSame(0, calculate_tax_cents(0, 700));
        $this->assertSame(700, calculate_tax_cents(10000, 700));
        $this->assertSame(7, calculate_tax_cents(100, 700));
        $this->assertSame(0, calculate_tax_cents(1, 700));
        $this->assertSame(1, calculate_tax_cents(15, 700));
        $this->assertSame(5, calculate_tax_cents(50, 1000));
    }
}
