<?php

namespace Tests\Feature\Console;

use Tests\TestCase;

class ProductionPreflightTest extends TestCase
{
    public function test_it_fails_with_debug_settings(): void
    {
        config(['app.debug' => true, 'app.url' => 'http://localhost']);

        $this->artisan('app:preflight')
            ->expectsOutputToContain('FAIL')
            ->assertExitCode(1);
    }

    public function test_it_passes_with_safe_production_settings(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug'                       => false,
            'app.url'                         => 'https://store.example',
            'app.key'                         => 'base64:' . base64_encode(random_bytes(32)),
            'session.secure'                  => true,
            'logging.default'                 => 'daily',
            'logging.channels.daily.level'    => 'warning',
            'services.moyasar.secret_key'     => 'sk_live_example',
            'services.moyasar.publishable_key' => 'pk_live_example',
            'services.moyasar.webhook_secret' => 'whsec_example',
            'app.name'                        => 'Creative Store',
            'store.legal.vat_number'          => '310123456700003',
            'store.legal.cr_number'           => '1010765432',
            'store.legal.configured'          => true,
            'mail.default'                    => 'smtp',
            'mail.from.address'               => 'no-reply@creativestore.sa',
            'store.support_email'             => 'care@creativestore.sa',
            'store.support_phone'             => '+966 11 234 5678',
            'filesystems.media_disk'          => 's3',
        ]);

        $this->artisan('app:preflight')
            ->expectsOutputToContain('Production settings look good.')
            ->assertExitCode(0);
    }

    public function test_it_refuses_demo_store_details_that_would_reach_customers(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.name'                        => 'Laravel',
            'services.moyasar.secret_key'     => '',
            'store.legal.vat_number'          => '300000000000003',
            'store.legal.cr_number'           => '1010000000',
            'store.legal.configured'          => false,
            'mail.default'                    => 'log',
            'mail.from.address'               => 'hello@example.com',
            'store.support_email'             => null,
        ]);

        $this->artisan('app:preflight')
            ->expectsOutputToContain('FAIL  APP_NAME is the store name')
            ->expectsOutputToContain('FAIL  Moyasar uses live keys')
            ->expectsOutputToContain('FAIL  VAT number is real')
            ->expectsOutputToContain('FAIL  CR number is real')
            ->expectsOutputToContain('FAIL  Legal names and address are set')
            ->expectsOutputToContain('FAIL  Mail is sent to customers')
            ->expectsOutputToContain('FAIL  Mail sender is your domain')
            ->expectsOutputToContain('FAIL  Support email and phone are set')
            ->assertExitCode(1);
    }
}
