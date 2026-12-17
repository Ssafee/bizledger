<?php

namespace App\Services;

use App\Support\Decimal;

/**
 * The only place invoice amounts are computed. Every line amount is rounded to
 * two decimals (half up) and the totals are sums of those rounded lines, so the
 * printed lines always add up to the printed total.
 */
class InvoiceCalculator
{
    /**
     * @param  array<int, array{quantity: string, unit_price: string, discount_type: ?string, discount_value: ?string, tax_rate: ?string, further_tax_rate?: ?string}>  $lines
     * @return array{lines: array<int, array<string, string>>, totals: array<string, string>}
     */
    public function calculate(array $lines): array
    {
        $totals = ['subtotal' => '0.00', 'discount_total' => '0.00', 'tax_total' => '0.00', 'grand_total' => '0.00'];
        $result = [];

        foreach ($lines as $key => $line) {
            $subtotal = Decimal::round(bcmul((string) $line['quantity'], (string) $line['unit_price'], 5));
            $value = (string) ($line['discount_value'] ?? '0');
            $discount = match ($line['discount_type'] ?? null) {
                'percent' => Decimal::round(bcdiv(bcmul($subtotal, $value, 6), '100', 6)),
                'fixed' => Decimal::round($value),
                default => '0.00',
            };
            $taxable = bcsub($subtotal, $discount, 2);
            $percent = fn ($rate) => Decimal::round(bcdiv(bcmul($taxable, (string) ($rate ?? '0'), 8), '100', 8));
            $tax = $percent($line['tax_rate'] ?? null);
            $further = $percent($line['further_tax_rate'] ?? null);
            $allTax = bcadd($tax, $further, 2);
            $total = bcadd($taxable, $allTax, 2);

            $result[$key] = [
                'line_subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'further_tax_amount' => $further,
                'line_total' => $total,
            ];
            $totals['subtotal'] = bcadd($totals['subtotal'], $subtotal, 2);
            $totals['discount_total'] = bcadd($totals['discount_total'], $discount, 2);
            $totals['tax_total'] = bcadd($totals['tax_total'], $allTax, 2);
            $totals['grand_total'] = bcadd($totals['grand_total'], $total, 2);
        }

        return ['lines' => $result, 'totals' => $totals];
    }
}
