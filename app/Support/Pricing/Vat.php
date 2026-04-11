<?php

namespace App\Support\Pricing;

/**
 * One place for VAT maths.
 *
 * Saudi rules require consumer prices to be shown VAT-inclusive, so by
 * default catalogue prices and shipping fees already contain VAT and the tax
 * is extracted from them (STORE_PRICES_INCLUDE_VAT=true). Setting it to false
 * keeps the older behaviour where VAT is added on top at checkout.
 *
 * VAT applies to the discounted goods and to the shipping fee alike.
 */
final class Vat
{
    public static function rate(): float
    {
        return (float) config('store.legal.vat_rate', 0.15);
    }

    public static function pricesIncludeVat(): bool
    {
        return (bool) config('store.prices_include_vat', true);
    }

    /** Rate as a label, e.g. "15". */
    public static function percent(): string
    {
        return rtrim(rtrim(number_format(self::rate() * 100, 2, '.', ''), '0'), '.');
    }

    /** Label for the VAT line, e.g. "Includes VAT (15%)" or "VAT (15%)". */
    public static function label(): string
    {
        return __(self::pricesIncludeVat() ? 'site.vat_included' : 'site.vat_rate_label', ['rate' => self::percent()]);
    }

    /** VAT contained in (inclusive) or due on top of (exclusive) an amount. */
    public static function of(float $amount): float
    {
        $rate = self::rate();
        $amount = max(0, $amount);

        return self::pricesIncludeVat()
            ? round($amount * $rate / (1 + $rate), 2)
            : round($amount * $rate, 2);
    }

    /**
     * Order totals from the three money inputs. Every page, the stored order
     * and the amount sent to the payment gateway use this, so they match.
     *
     * @return array{subtotal: float, discount: float, shipping_fee: float, tax_total: float, total: float}
     */
    public static function totals(float $subtotal, float $discount, float $shippingFee = 0.0): array
    {
        $subtotal = round(max(0, $subtotal), 2);
        $discount = round(max(0, min($discount, $subtotal)), 2);
        $shippingFee = round(max(0, $shippingFee), 2);

        $base = round($subtotal - $discount + $shippingFee, 2);
        $tax = self::of($base);

        return [
            'subtotal'     => $subtotal,
            'discount'     => $discount,
            'shipping_fee' => $shippingFee,
            'tax_total'    => $tax,
            'total'        => self::pricesIncludeVat() ? $base : round($base + $tax, 2),
        ];
    }
}
