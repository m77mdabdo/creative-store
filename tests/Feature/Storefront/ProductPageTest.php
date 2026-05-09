<?php

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use BuildsShop;
    use RefreshDatabase;

    public function test_share_buttons_open_real_share_pages(): void
    {
        $product = $this->product(289, ['slug' => 'silver-mist']);
        $this->variant($product, stock: 3);

        $html = $this->get(route('products.show', 'silver-mist'))->assertOk()->getContent();
        $encodedUrl = urlencode(route('products.show', 'silver-mist'));

        $this->assertStringContainsString('https://wa.me/?text=', $html);
        $this->assertStringContainsString('https://x.com/intent/post?url=' . $encodedUrl, $html);
        $this->assertStringContainsString('https://www.facebook.com/sharer/sharer.php?u=' . $encodedUrl, $html);
        $this->assertStringNotContainsString('fa-google-plus', $html);
        $this->assertDoesNotMatchRegularExpression('#<a href="\#" class="tooltip100"#', $html);
    }

    public function test_the_price_says_it_includes_vat(): void
    {
        $product = $this->product(289, ['slug' => 'silver-mist']);
        $this->variant($product, stock: 3);

        $this->get(route('products.show', 'silver-mist'))->assertOk()->assertSee('Price includes VAT');
    }

    public function test_icons_have_meaningful_alt_text(): void
    {
        $product = $this->product(289, ['slug' => 'silver-mist']);
        $this->variant($product, stock: 3);

        $html = $this->get(route('products.show', 'silver-mist'))->getContent()
            . $this->get(route('contact.index'))->getContent();

        $this->assertStringNotContainsString('alt="ICON"', $html);
        $this->assertStringNotContainsString('alt="wishlist"', $html);
    }
}
