<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Refuses to continue a deploy when the server's settings would expose the
 * store or break it for customers: debug pages on, a non-production
 * environment, a plain-HTTP URL, no application key, debug logging, test or
 * missing payment keys, demo legal details on tax invoices, mail that cannot
 * reach customers (they need it to verify their account), missing contact
 * details or a missing public storage link.
 *
 *   php artisan app:preflight          (exits 1 when anything is wrong)
 */
class ProductionPreflightCommand extends Command
{
    /** ZATCA-format demo values used as defaults in config/store.php. */
    private const DEMO_VAT_NUMBERS = ['300000000000003'];

    private const DEMO_CR_NUMBERS = ['1010000000'];

    protected $signature = 'app:preflight';

    protected $description = 'Check the production settings before going live';

    public function handle(): int
    {
        $checks = [
            'APP_ENV is production'            => app()->environment('production'),
            'APP_DEBUG is false'               => config('app.debug') === false,
            'APP_KEY is set'                   => filled(config('app.key')),
            'APP_URL uses https'               => str_starts_with((string) config('app.url'), 'https://'),
            'Session cookie is secure'         => (bool) config('session.secure'),
            'Log level is not debug'           => ! in_array('debug', $this->logLevels(), true),
            'APP_NAME is the store name'       => ! in_array(strtolower(trim((string) config('app.name'))), ['', 'laravel'], true),
            'Moyasar uses live keys'           => str_starts_with((string) config('services.moyasar.secret_key'), 'sk_live_')
                                                  && str_starts_with((string) config('services.moyasar.publishable_key'), 'pk_live_'),
            'Moyasar webhook secret is set'    => filled(config('services.moyasar.webhook_secret')),
            'VAT number is real (15 digits, 3…3)' => $this->isRealVatNumber((string) config('store.legal.vat_number')),
            'CR number is real'                => ! in_array((string) config('store.legal.cr_number'), self::DEMO_CR_NUMBERS, true)
                                                  && preg_match('/^\d{10}$/', (string) config('store.legal.cr_number')) === 1,
            'Legal names and address are set'  => (bool) config('store.legal.configured'),
            'Mail is sent to customers'        => ! in_array(config('mail.default'), ['log', 'array'], true),
            'Mail sender is your domain'       => $this->isRealAddress((string) config('mail.from.address')),
            'Support email and phone are set'  => filled(config('store.support_email')) && filled(config('store.support_phone')),
            'Public storage link exists'       => config('filesystems.media_disk') !== 'public' || is_link(public_path('storage')) || is_dir(public_path('storage')),
        ];

        $failed = 0;

        foreach ($checks as $label => $passed) {
            $this->line(($passed ? '<info>  ok </info> ' : '<error> FAIL </error> ') . $label);
            $failed += $passed ? 0 : 1;
        }

        if ($failed > 0) {
            $this->newLine();
            $this->error("$failed setting(s) must be fixed in .env before this server goes live.");

            return self::FAILURE;
        }

        $this->info('Production settings look good.');

        return self::SUCCESS;
    }

    private function isRealVatNumber(string $number): bool
    {
        return preg_match('/^3\d{13}3$/', $number) === 1
            && ! in_array($number, self::DEMO_VAT_NUMBERS, true);
    }

    private function isRealAddress(string $email): bool
    {
        $domain = strtolower((string) substr(strrchr($email, '@') ?: '', 1));

        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && ! in_array($domain, ['example.com', 'example.org', 'example.net', 'your-store.example'], true)
            && ! str_ends_with($domain, '.test')
            && ! str_ends_with($domain, '.example');
    }

    /**
     * Levels of the default log channel, following a "stack" into its channels.
     *
     * @return list<string|null>
     */
    private function logLevels(): array
    {
        $default = (string) config('logging.default');
        $channels = config("logging.channels.$default.driver") === 'stack'
            ? (array) config("logging.channels.$default.channels", [])
            : [$default];

        return array_map(fn ($channel) => config("logging.channels.$channel.level"), $channels);
    }
}
