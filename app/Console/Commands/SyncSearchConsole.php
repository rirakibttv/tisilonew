<?php

namespace App\Console\Commands;

use App\Models\SiteSetting;
use App\Services\GoogleSearchConsoleService;
use Illuminate\Console\Command;

class SyncSearchConsole extends Command
{
    protected $signature = 'search-console:sync';

    protected $description = 'Refresh Search Console performance and product rankings';

    public function handle(GoogleSearchConsoleService $console): int
    {
        $settings = SiteSetting::valuesFor('seo');
        if (! filter_var($settings['search_console_enabled'] ?? false, FILTER_VALIDATE_BOOL)) {
            return self::SUCCESS;
        }

        $property = trim((string) ($settings['search_console_property_url'] ?? ''));
        $account = (string) (SiteSetting::secretsFor('seo')['search_console_service_account_json'] ?? '');
        if ($property === '' || $account === '') {
            $this->error('Search Console configuration is incomplete.');

            return self::FAILURE;
        }

        $report = $console->performance($account, $property);
        $summary = $report['summary'];
        SiteSetting::put('seo', [
            ...$settings,
            'search_console_clicks' => $summary['clicks'],
            'search_console_impressions' => $summary['impressions'],
            'search_console_ctr' => $summary['ctr'].'%',
            'search_console_average_position' => $summary['position'],
            'search_console_top_queries' => json_encode($report['rows'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            'search_console_product_rankings' => $report['product_rows'],
            'search_console_last_synced_at' => now()->toIso8601String(),
        ]);

        return self::SUCCESS;
    }
}
