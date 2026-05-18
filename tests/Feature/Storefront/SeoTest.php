<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsShop;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use BuildsShop;
    use RefreshDatabase;

    private function category(): Category
    {
        $category = Category::factory()->create(['slug' => 'women', 'is_active' => true, 'parent_id' => null]);
        $category->translations()->create(['locale' => 'en', 'name' => 'Women', 'description' => null]);
        $category->translations()->create(['locale' => 'ar', 'name' => 'نساء', 'description' => null]);

        return $category;
    }

    public function test_each_category_page_has_its_own_title_heading_and_canonical(): void
    {
        $category = $this->category();
        $this->product(250, ['category_id' => $category->id]);

        $html = $this->get(route('products.index', ['category' => 'women']))->assertOk()->getContent();

        $this->assertStringContainsString('<title>Women | Shop | ' . config('app.name') . '</title>', $html);
        $this->assertMatchesRegularExpression('#<h1[^>]*>\s*Women\s*</h1>#', $html);
        $this->assertStringContainsString('<link rel="canonical" href="' . route('products.index') . '?category=women">', $html);
        $this->assertStringContainsString('Shop Women at Creative Store', $html);
        $this->assertStringNotContainsString('name="robots"', $html);
    }

    public function test_searches_and_filters_are_kept_out_of_the_index(): void
    {
        $this->get(route('products.index', ['q' => 'dress']))->assertOk()->assertSee('noindex, follow', false);
        $this->get(route('products.index', ['min' => 100, 'max' => 250]))->assertOk()->assertSee('noindex, follow', false);
        $this->get(route('products.index'))->assertOk()->assertDontSee('noindex', false);
    }

    public function test_price_filters_are_in_riyals_not_dollars(): void
    {
        $html = $this->get(route('products.index'))->assertOk()->getContent();

        $this->assertStringNotContainsString('$0.00', $html);
        $this->assertStringContainsString('100 – 250', $html);
    }

    public function test_main_pages_have_one_h1(): void
    {
        foreach (['home', 'products.index', 'blog.index', 'about.index', 'contact.index'] as $route) {
            $html = $this->get(route($route))->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, '<h1'), "$route should have exactly one <h1>");
        }
    }

    public function test_private_pages_are_not_indexed(): void
    {
        // The register page loads the Vite bundle, which CI does not build.
        $this->withoutVite();

        $this->get(route('login'))->assertOk()->assertSee('noindex, follow', false);
        $this->get(route('register'))->assertOk()->assertSee('noindex, follow', false);
        $this->get(route('forgot-password'))->assertOk()->assertSee('noindex, follow', false)->assertSee('<title>', false);
        $this->get(route('cart.index'))->assertOk()->assertSee('noindex, follow', false);
        $this->get(route('tracking.search-form'))->assertOk()->assertSee('noindex, follow', false);
    }

    public function test_titles_use_the_store_name(): void
    {
        $this->get(route('home'))->assertOk()->assertDontSee('| Laravel', false);
    }
}
