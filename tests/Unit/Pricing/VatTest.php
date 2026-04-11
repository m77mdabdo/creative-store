<?php

namespace Tests\Unit\Pricing;

use App\Support\Pricing\Vat;
use Tests\TestCase;

class VatTest extends TestCase
{
    public function test_prices_include_vat_by_default(): void
    {
        $this->assertTrue(Vat::pricesIncludeVat());

        $totals = Vat::totals(289, 0, 20);

        // The customer pays exactly the shown prices; VAT is the part inside them.
        $this->assertSame(309.0, $totals['total']);
        $this->assertSame(40.3, $totals['tax_total']);
    }

    public function test_vat_is_charged_on_shipping_and_after_the_discount(): void
    {
        $totals = Vat::totals(200, 50, 30);

        $this->assertSame(180.0, $totals['total']);
        $this->assertSame(23.48, $totals['tax_total']); // 180 * 15 / 115
    }

    public function test_a_discount_never_exceeds_the_goods(): void
    {
        $totals = Vat::totals(100, 500, 20);

        $this->assertSame(100.0, $totals['discount']);
        $this->assertSame(20.0, $totals['total']);
        $this->assertSame(2.61, $totals['tax_total']);
    }

    public function test_exclusive_prices_add_vat_on_top_including_shipping(): void
    {
        config(['store.prices_include_vat' => false]);

        $totals = Vat::totals(289, 0, 20);

        $this->assertSame(46.35, $totals['tax_total']);
        $this->assertSame(355.35, $totals['total']);
    }

    public function test_the_label_matches_the_mode(): void
    {
        app()->setLocale('en');
        $this->assertSame('Includes VAT (15%)', Vat::label());

        config(['store.prices_include_vat' => false]);
        $this->assertSame('VAT (15%)', Vat::label());
    }
}
