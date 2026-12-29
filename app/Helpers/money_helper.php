<?php

declare(strict_types=1);

if (! function_exists('to_cents')) {
    /**
     * Converts a major-unit monetary value (e.g. "1,250.50", "19.99", 150)
     * into exact 64-bit integer minor units (cents / satang) without floating-point drift.
     *
     * @throws InvalidArgumentException When input is not a valid monetary number.
     */
    function to_cents(int|float|string $amount): int
    {
        if (is_int($amount)) {
            return $amount * 100;
        }

        if (is_float($amount)) {
            if (is_nan($amount) || is_infinite($amount)) {
                throw new InvalidArgumentException('Monetary amount cannot be NaN or infinite.');
            }

            $raw = number_format($amount, 6, '.', '');
        } else {
            $raw = trim($amount);
            $raw = str_replace(',', '', $raw);
        }

        if ($raw === '' || preg_match('/^([+-])?(\d+)(?:\.(\d+))?$/', $raw, $matches) !== 1) {
            throw new InvalidArgumentException(sprintf('Invalid monetary amount "%s".', (string) $amount));
        }

        $isNegative = ($matches[1] ?? '') === '-';
        $majorPart  = ltrim($matches[2], '0');
        $majorUnits = $majorPart === '' ? 0 : (int) $majorPart;

        $fractionStr = $matches[3] ?? '';
        $paddedFrac  = str_pad(substr($fractionStr, 0, 2), 2, '0');
        $minorUnits  = (int) $paddedFrac;

        // Deterministic half-up rounding if a 3rd fractional digit is present
        if (strlen($fractionStr) >= 3 && (int) $fractionStr[2] >= 5) {
            $minorUnits++;
        }

        $totalCents = ($majorUnits * 100) + $minorUnits;

        if ($totalCents === 0) {
            return 0;
        }

        return $isNegative ? -$totalCents : $totalCents;
    }
}

if (! function_exists('cents_to_decimal')) {
    /**
     * Formats integer minor units as a plain decimal string (e.g. "1250.50", "-0.75")
     * suitable for HTML numeric inputs, using pure integer arithmetic.
     */
    function cents_to_decimal(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $abs  = abs($cents);

        $major = intdiv($abs, 100);
        $minor = $abs % 100;

        return sprintf('%s%d.%02d', $sign, $major, $minor);
    }
}

if (! function_exists('format_money')) {
    /**
     * Formats integer minor units for human display (e.g. "฿1,250.50" or "1,250.50")
     * using pure integer division and modulo (zero floating-point math).
     */
    function format_money(int $cents, string $currency = 'THB', bool $withSymbol = true): string
    {
        $sign  = $cents < 0 ? '-' : '';
        $abs   = abs($cents);
        $major = intdiv($abs, 100);
        $minor = $abs % 100;

        $majorFormatted = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', (string) $major) ?? (string) $major;
        $numberPart     = sprintf('%s.%02d', $majorFormatted, $minor);

        if (! $withSymbol) {
            return $sign . $numberPart;
        }

        $code    = strtoupper(trim($currency));
        $symbols = [
            'THB' => '฿',
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            'JPY' => '¥',
        ];

        $prefix = $symbols[$code] ?? ($code !== '' ? $code . ' ' : '');

        return $sign . $prefix . $numberPart;
    }
}

if (! function_exists('calculate_tax_cents')) {
    /**
     * Computes tax in minor units from basis points (e.g. 700 bps = 7.00%)
     * using pure integer half-up rounding.
     */
    function calculate_tax_cents(int $amountCents, int $taxRateBps): int
    {
        if ($amountCents === 0 || $taxRateBps <= 0) {
            return 0;
        }

        $sign    = $amountCents < 0 ? -1 : 1;
        $product = abs($amountCents) * $taxRateBps;
        $rounded = intdiv($product + 5000, 10000);

        return $sign * $rounded;
    }
}
