<?php

namespace Tests\Feature\Storefront;

use App\Models\Page;
use Database\Seeders\LegalPagesSeeder;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AboutContactContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_about_page_names_the_store_and_its_pictures_exist(): void
    {
        $this->seed(PageSeeder::class);

        foreach (['en' => 'Creative Store', 'ar' => 'كرييتف ستور'] as $locale => $brand) {
            app()->setLocale($locale);
            $html = $this->get(route('about.index'))->assertOk()->getContent();

            $this->assertStringContainsString($brand, $html);
            $this->assertStringNotContainsString('App Store', $html);
            $this->assertStringContainsString('<h1', $html);

            preg_match_all('#/(cozastore/images/[a-z0-9-]+\.jpg)#', $html, $pictures);
            $this->assertNotEmpty($pictures[1]);

            foreach (array_unique($pictures[1]) as $picture) {
                $this->assertFileExists(public_path($picture));
            }
        }
    }

    public function test_the_contact_page_shows_the_configured_details_and_no_placeholders(): void
    {
        config(['store.support_phone' => '+966 11 234 5678', 'store.support_email' => 'care@shop.example']);
        $this->seed(PageSeeder::class);

        app()->setLocale('ar');

        $this->get(route('contact.index'))
            ->assertOk()
            ->assertSee('أرسل لنا رسالة')
            ->assertSee('+966 11 234 5678')
            ->assertSee('care@shop.example')
            ->assertDontSee('5X XXX')
            ->assertDontSee('appstore');
    }

    public function test_policies_never_print_a_made_up_email_or_phone(): void
    {
        config(['store.support_phone' => null, 'store.support_email' => null]);
        $this->seed(LegalPagesSeeder::class);

        $text = Page::query()->where('slug', 'terms')->first()->translations()->pluck('content')->implode(' ');

        $this->assertStringNotContainsString('creativestore.test', $text);
        $this->assertStringNotContainsString('000 0000', $text);
        $this->assertStringContainsString('/contact', $text);
    }

    public function test_the_data_fix_repairs_content_seeded_by_the_first_version(): void
    {
        $page = Page::query()->create(['slug' => 'about', 'is_active' => true]);
        $page->translations()->create([
            'locale'  => 'en',
            'title'   => 'About',
            'content' => json_encode(['story_text_1' => 'At App Store we care.', 'image_1' => 'images/about-01.jpg'], JSON_UNESCAPED_SLASHES),
        ]);

        $migration = require database_path('migrations/2026_04_17_120000_fix_about_and_contact_page_content.php');
        $migration->up();

        $content = DB::table('page_translations')->value('content');
        $this->assertStringContainsString('At Creative Store we care.', $content);
        $this->assertStringContainsString('cozastore/images/about-01.jpg', $content);
    }
}
