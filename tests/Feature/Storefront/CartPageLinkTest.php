<?php

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

class CartPageLinkTest extends TestCase
{
    use BuildsShop;
    use RefreshDatabase;

    public function test_the_side_cart_links_to_the_real_cart_page(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('href="' . route('cart.index') . '"', $html);
        $this->assertStringNotContainsString('cart/view', $html);
    }

    public function test_the_old_cart_view_link_redirects_and_keeps_the_items(): void
    {
        $product = $this->product(150);
        $variant = $this->variant($product, stock: 5);

        $this->withSession(['cart' => [$this->cartLine($product, $variant)]])
            ->get(route('cart.view'))
            ->assertRedirect(route('cart.index'))
            ->assertStatus(301);

        $this->withSession(['cart' => [$this->cartLine($product, $variant)]])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('150.00');
    }
}
