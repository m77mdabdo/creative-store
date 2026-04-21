<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The first About and Contact seed shipped with a wrong store name
 * ("App Store"), theme pictures under a path that does not exist and
 * placeholder phone / email values. This rewrites only those exact
 * strings; text edited in the dashboard is left as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        $replacements = [
            'ar' => [
                'App Store'                   => 'كرييتف ستور',
                'ارسل لنا رسالة'             => 'أرسل لنا رسالة',
            ],
            'en' => [
                'App Store' => 'Creative Store',
            ],
        ];

        $shared = [
            '"images/about-01.jpg"'          => '"cozastore/images/about-01.jpg"',
            '"images/about-02.jpg"'          => '"cozastore/images/about-02.jpg"',
            '"+966 5X XXX XXXX"'             => '""',
            '"support@appstore.com"'         => '""',
        ];

        $rows = DB::table('page_translations')
            ->join('pages', 'pages.id', '=', 'page_translations.page_id')
            ->whereIn('pages.slug', ['about', 'contact'])
            ->select('page_translations.id', 'page_translations.locale', 'page_translations.content')
            ->get();

        foreach ($rows as $row) {
            $content = (string) $row->content;
            $fixed = strtr($content, ($replacements[$row->locale] ?? []) + $shared);

            if ($fixed !== $content) {
                DB::table('page_translations')->where('id', $row->id)->update(['content' => $fixed]);
            }
        }
    }

    public function down(): void
    {
        // Data correction only; the old values were wrong.
    }
};
