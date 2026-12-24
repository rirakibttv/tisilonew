<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Services\CloudflareApiService;
use App\Services\FacebookAutoPostService;
use App\Services\GoogleAnalyticsService;
use App\Services\GoogleSearchConsoleService;
use App\Services\MetaCatalogService;
use App\Services\SitemapService;
use App\Services\SmsGatewayService;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ApiIntegrationSettings extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'api-integrations';

    protected string $view = 'filament.pages.api-integration-settings';

    /** @var array<string, mixed> */
    public array $data = [];

    public string $section = 'payment';

    /** @var array<string, string> */
    public const SECTIONS = [
        'payment' => 'Payment Gateway',
        'sms' => 'SMS Gateway',
        'courier' => 'Courier API',
        'facebook_capi' => 'Facebook CAPI',
        'facebook_catalog' => 'Meta Catalog',
        'facebook_auto_post' => 'FB Auto Post',
        'search_console' => 'Google Search Console',
        'fraud' => 'Manage Fraud Checker',
        'google_analytics' => 'Google Analytics',
        'google_tag_manager' => 'Google Tag Manager',
        'cloudflare' => 'Cloudflare API',
    ];

    public function mount(): void
    {
        $this->section = request()->string('section', 'payment')->toString();
        abort_unless(array_key_exists($this->section, self::SECTIONS), 404);

        $values = SiteSetting::valuesFor($this->settingKey());

        if ($this->section === 'search_console') {
            $values = app(SitemapService::class)->settings();
        }

        foreach ($this->secretFields() as $field) {
            $values[$field] = null;
        }

        if ($this->section === 'facebook_catalog') {
            $values['feed_url'] = app(MetaCatalogService::class)->feedUrl()
                ?? 'Save settings to generate the secure feed URL.';
        }

        $this->form->fill($values);
    }

    public function getTitle(): string|Htmlable
    {
        return self::SECTIONS[$this->section];
    }

    public function getSubheading(): ?string
    {
        return match ($this->section) {
            'cloudflare' => 'Read zone traffic and configuration, verify access, and purge CDN cache securely.',
            'google_analytics' => 'Send ecommerce events to GA4 and read verified reporting data back into Tisilo.',
            'search_console' => 'Manage Search Console, generate the complete sitemap every hour, and submit sitemap updates to Google automatically.',
            'facebook_catalog' => 'Sync published products, inventory, pricing, images and Tisilo category hierarchy with Meta Commerce Catalog.',
            'facebook_auto_post' => 'Get managed Pages securely from the saved CAPI token and publish newly released products automatically.',
            default => 'Credentials are encrypted. Saving settings never sends a test request, SMS, event, or social post.',
        };
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components($this->components())
            ->statePath('data');
    }

    public function save(): void
    {
        $values = $this->form->getState();
        $secretUpdates = [];

        foreach ($this->secretFields() as $field) {
            $value = $values[$field] ?? null;
            unset($values[$field]);

            if (filled($value)) {
                $secretUpdates[$field] = $value;
            }
        }

        if ($this->section === 'facebook_catalog'
            && blank(SiteSetting::secretsFor('facebook_catalog')['feed_token'] ?? null)) {
            $secretUpdates['feed_token'] = Str::random(64);
        }

        if ($this->section === 'facebook_auto_post' && filled($values['page_id'] ?? null)) {
            $discoveredPage = app(FacebookAutoPostService::class)->discoveredPage((string) $values['page_id']);
            if ($discoveredPage) {
                $values['page_name'] = $discoveredPage['name'];
                $secretUpdates['page_access_token'] = $discoveredPage['token'];
            }
        }

        SiteSetting::put(
            $this->settingKey(),
            [...SiteSetting::valuesFor($this->settingKey()), ...$values],
            $secretUpdates,
        );

        Notification::make()
            ->success()
            ->title(self::SECTIONS[$this->section].' saved securely')
            ->send();

        $fresh = SiteSetting::valuesFor($this->settingKey());
        foreach ($this->secretFields() as $field) {
            $fresh[$field] = null;
        }

        if ($this->section === 'facebook_catalog') {
            $fresh['feed_url'] = app(MetaCatalogService::class)->feedUrl()
                ?? 'Save settings to generate the secure feed URL.';
        }
        if ($this->section === 'search_console') {
            $fresh = app(SitemapService::class)->settings();
            $fresh['search_console_service_account_json'] = null;
        }
        $this->form->fill($fresh);
    }

    private function settingKey(): string
    {
        return match ($this->section) {
            'search_console' => 'seo',
            'fraud' => 'fraud',
            default => $this->section,
        };
    }

    /** @return array<string> */
    private function secretFields(): array
    {
        return match ($this->section) {
            'payment' => [
                'bkash_password', 'bkash_app_key', 'bkash_app_secret',
                'sslcommerz_store_password', 'shurjopay_password',
                'aamarpay_signature_key', 'uddoktapay_api_key',
            ],
            'sms' => ['api_key', 'creative_design_api_key', 'admin_phone_list'],
            'courier' => [
                'steadfast_api_key', 'steadfast_secret_key',
                'pathao_client_secret', 'pathao_password', 'pathao_access_token',
                'redx_access_token',
            ],
            'facebook_capi' => ['access_token'],
            'facebook_catalog' => ['access_token'],
            'facebook_auto_post' => ['page_access_token'],
            'search_console' => ['search_console_service_account_json'],
            'fraud' => ['fraud_api_key', 'duplicate_order_api_key'],
            'google_analytics' => ['measurement_protocol_secret', 'service_account_json'],
            'google_tag_manager' => ['environment_auth', 'environment_preview'],
            'cloudflare' => ['api_token'],
            default => [],
        };
    }

    /** @return array<mixed> */
    private function components(): array
    {
        return match ($this->section) {
            'payment' => $this->paymentComponents(),
            'sms' => $this->smsComponents(),
            'courier' => $this->courierComponents(),
            'facebook_capi' => $this->facebookCapiComponents(),
            'facebook_catalog' => $this->facebookCatalogComponents(),
            'facebook_auto_post' => $this->facebookAutoPostComponents(),
            'search_console' => $this->searchConsoleComponents(),
            'fraud' => $this->fraudComponents(),
            'google_analytics' => $this->googleAnalyticsComponents(),
            'google_tag_manager' => $this->googleTagManagerComponents(),
            'cloudflare' => $this->cloudflareComponents(),
        };
    }

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        return match ($this->section) {
            'facebook_catalog' => [
                Action::make('verifyMetaCatalog')->label('Verify Catalog')->icon('heroicon-o-signal')->action('verifyMetaCatalog'),
                Action::make('syncMetaCatalog')->label('Sync Products & Categories')->icon('heroicon-o-arrow-path')->requiresConfirmation()
                    ->modalDescription('Meta will fetch the secure Tisilo feed and update product, price, stock and category data in the configured catalog.')
                    ->action('syncMetaCatalog'),
            ],
            'facebook_auto_post' => [
                Action::make('discoverFacebookPages')->label('Get Pages from CAPI')->icon('heroicon-o-arrow-down-tray')->action('discoverFacebookPages'),
                Action::make('verifyFacebookPage')->label('Verify Selected Page')->icon('heroicon-o-signal')->action('verifyFacebookPage'),
            ],
            'sms' => [
                Action::make('sendTestSms')->label('Send Test SMS')->icon('heroicon-o-paper-airplane')->requiresConfirmation()->action('sendTestSms'),
            ],
            'search_console' => [
                Action::make('verifySearchConsole')->label('Verify Access')->icon('heroicon-o-signal')->action('verifySearchConsole'),
                Action::make('syncSearchConsole')->label('Sync Search Data')->icon('heroicon-o-arrow-down-tray')->action('syncSearchConsole'),
                Action::make('syncSitemap')->label('Update Sitemap Now')->icon('heroicon-o-arrow-path')->action('syncSitemap'),
                Action::make('submitSearchConsoleSitemap')->label('Submit Existing Sitemap')->icon('heroicon-o-paper-airplane')->requiresConfirmation()->action('submitSearchConsoleSitemap'),
            ],
            'google_analytics' => [
                Action::make('verifyGoogleAnalytics')->label('Verify Event Delivery')->icon('heroicon-o-signal')->action('verifyGoogleAnalytics'),
                Action::make('syncGoogleAnalytics')->label('Sync GA4 Report')->icon('heroicon-o-arrow-down-tray')->action('syncGoogleAnalytics'),
            ],
            'cloudflare' => [
                Action::make('testCloudflareConnection')->label('Verify Connection')->icon('heroicon-o-signal')->action('testCloudflareConnection'),
                Action::make('syncCloudflare')->label('Sync Zone Data')->icon('heroicon-o-arrow-down-tray')->action('syncCloudflare'),
                Action::make('purgeCloudflareCache')
                    ->label('Purge CDN Cache')
                    ->icon('heroicon-o-arrow-path')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('This clears all cached files for this Cloudflare zone. The origin may receive extra traffic while the cache warms again.')
                    ->action('purgeCloudflareCache'),
            ],
            default => [],
        };
    }

    public function verifySearchConsole(GoogleSearchConsoleService $searchConsole): void
    {
        try {
            [$values, $serviceAccount] = $this->searchConsoleConfiguration();
            $site = $searchConsole->site($serviceAccount, (string) $values['search_console_property_url']);
            $this->storeIntegrationStatus('seo', [
                'search_console_permission_level' => $site['permissionLevel'] ?? 'verified',
                'search_console_last_verified_at' => now()->toIso8601String(),
            ], 'search_console_service_account_json');
            Notification::make()->success()->title('Search Console access verified')
                ->body('Permission: '.($site['permissionLevel'] ?? 'verified'))->send();
        } catch (Throwable $exception) {
            $this->integrationFailure('Search Console verification failed', $exception);
        }
    }

    public function syncSearchConsole(GoogleSearchConsoleService $searchConsole): void
    {
        try {
            [$values, $serviceAccount] = $this->searchConsoleConfiguration();
            $report = $searchConsole->performance($serviceAccount, (string) $values['search_console_property_url']);
            $summary = $report['summary'];
            $this->storeIntegrationStatus('seo', [
                'search_console_clicks' => $summary['clicks'],
                'search_console_impressions' => $summary['impressions'],
                'search_console_ctr' => $summary['ctr'].'%',
                'search_console_average_position' => $summary['position'],
                'search_console_top_queries' => json_encode($report['rows'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'search_console_product_rankings' => $report['product_rows'],
                'search_console_last_synced_at' => now()->toIso8601String(),
            ], 'search_console_service_account_json');
            Notification::make()->success()->title('Search Console data synced')
                ->body("{$summary['clicks']} clicks · {$summary['impressions']} impressions in the last 28 days")->send();
        } catch (Throwable $exception) {
            $this->integrationFailure('Search Console sync failed', $exception);
        }
    }

    public function submitSearchConsoleSitemap(GoogleSearchConsoleService $searchConsole): void
    {
        try {
            [$values, $serviceAccount] = $this->searchConsoleConfiguration();
            $sitemap = trim((string) ($values['search_console_sitemap_url'] ?? ''));
            if (! filter_var($sitemap, FILTER_VALIDATE_URL)) {
                throw new RuntimeException('Save a valid sitemap URL first.');
            }
            $searchConsole->submitSitemap($serviceAccount, (string) $values['search_console_property_url'], $sitemap);
            $this->storeIntegrationStatus('seo', [
                'search_console_last_sitemap_submitted_at' => now()->toIso8601String(),
            ], 'search_console_service_account_json');
            Notification::make()->success()->title('Sitemap submitted to Google')->body($sitemap)->send();
        } catch (Throwable $exception) {
            $this->integrationFailure('Sitemap submission failed', $exception);
        }
    }

    public function syncSitemap(SitemapService $sitemap): void
    {
        try {
            $result = $sitemap->sync();
            $this->refreshSearchConsoleForm();

            Notification::make()->success()->title('Sitemap updated successfully')
                ->body($result['url_count'].' URLs · '.$result['submission_status'])->send();
        } catch (Throwable $exception) {
            $this->refreshSearchConsoleForm();
            $this->integrationFailure('Automatic sitemap update failed', $exception);
        }
    }

    public function sendTestSms(SmsGatewayService $sms): void
    {
        try {
            $number = trim((string) ($this->data['test_phone_number'] ?? ''));
            if ($number === '') {
                throw new RuntimeException('Enter a test phone number first.');
            }

            $providerName = (string) (SiteSetting::valuesFor('sms')['provider'] ?? 'SMS');
            $result = $sms->sendNow($number, 'Tisilo '.$providerName.' SMS gateway test successful.');
            if ($result['skipped'] ?? false) {
                throw new RuntimeException('Enable a supported SMS provider and save its API key first.');
            }

            SiteSetting::put('sms', [
                ...SiteSetting::valuesFor('sms'),
                'last_test_status' => 'Successful',
                'last_test_at' => now()->toIso8601String(),
            ]);
            $this->refreshSmsForm();

            Notification::make()->success()->title($providerName.' test SMS sent')
                ->body($number.' · Message ID: '.$result['message_id'])->send();
        } catch (Throwable $exception) {
            SiteSetting::put('sms', [
                ...SiteSetting::valuesFor('sms'),
                'last_test_status' => 'Failed — '.$exception->getMessage(),
                'last_test_at' => now()->toIso8601String(),
            ]);
            $this->refreshSmsForm();
            $this->integrationFailure('Test SMS failed', $exception);
        }
    }

    public function verifyMetaCatalog(MetaCatalogService $catalog): void
    {
        try {
            $result = $catalog->verify();
            $this->storeIntegrationStatus('facebook_catalog', [
                'catalog_name' => $result['name'] ?? null,
                'remote_product_count' => (int) ($result['product_count'] ?? 0),
                'last_verified_at' => now()->toIso8601String(),
            ], 'access_token');
            $this->fillMetaCatalogFeedUrl();

            Notification::make()->success()->title('Meta Catalog access verified')
                ->body(($result['name'] ?? 'Catalog').' · '.number_format((int) ($result['product_count'] ?? 0)).' items')->send();
        } catch (Throwable $exception) {
            $this->integrationFailure('Meta Catalog verification failed', $exception);
        }
    }

    public function discoverFacebookPages(FacebookAutoPostService $autoPost): void
    {
        try {
            $result = $autoPost->discoverPagesFromCapi();
            $this->refreshFacebookAutoPostForm();

            Notification::make()->success()->title('Facebook Pages loaded securely')
                ->body($result['count'].' manageable Page(s) found. Select a Page and save FB Auto Post settings.')->send();
        } catch (Throwable $exception) {
            $this->integrationFailure('Facebook Page discovery failed', $exception);
        }
    }

    public function verifyFacebookPage(FacebookAutoPostService $autoPost): void
    {
        try {
            $page = $autoPost->verifyPage();
            $this->refreshFacebookAutoPostForm();

            Notification::make()->success()->title('Facebook Page verified')
                ->body((string) ($page['name'] ?? $page['id'] ?? 'Connected'))->send();
        } catch (Throwable $exception) {
            $this->integrationFailure('Facebook Page verification failed', $exception);
        }
    }

    public function syncMetaCatalog(MetaCatalogService $catalog): void
    {
        try {
            $result = $catalog->sync();
            $fresh = SiteSetting::valuesFor('facebook_catalog');
            $fresh['access_token'] = null;
            $this->form->fill($fresh);
            $this->fillMetaCatalogFeedUrl();

            Notification::make()->success()->title('Meta Catalog sync queued')
                ->body(number_format($result['itemCount']).' published products with category hierarchy were sent for ingestion.')->send();
        } catch (Throwable $exception) {
            $this->integrationFailure('Meta Catalog sync failed', $exception);
        }
    }

    public function verifyGoogleAnalytics(GoogleAnalyticsService $analytics): void
    {
        try {
            $analytics->validateMeasurementProtocol();
            $this->storeIntegrationStatus('google_analytics', [
                'last_event_validation_at' => now()->toIso8601String(),
                'event_delivery_status' => 'Validated',
            ], ['measurement_protocol_secret', 'service_account_json']);
            Notification::make()->success()->title('GA4 event delivery verified')
                ->body('The Measurement Protocol accepted the validation event. New storefront events will be queued for GA4.')->send();
        } catch (Throwable $exception) {
            $this->integrationFailure('GA4 event validation failed', $exception);
        }
    }

    public function syncGoogleAnalytics(GoogleAnalyticsService $analytics): void
    {
        try {
            $report = $analytics->report();
            $summary = $report['summary'];
            $this->storeIntegrationStatus('google_analytics', [
                'report_active_users' => $summary['active_users'],
                'report_sessions' => $summary['sessions'],
                'report_event_count' => $summary['event_count'],
                'report_revenue' => $summary['revenue'],
                'report_rows' => json_encode($report['rows'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'last_report_synced_at' => now()->toIso8601String(),
            ], ['measurement_protocol_secret', 'service_account_json']);
            Notification::make()->success()->title('GA4 report synced')
                ->body("{$summary['active_users']} users · {$summary['sessions']} sessions · {$summary['event_count']} events")->send();
        } catch (Throwable $exception) {
            $this->integrationFailure('GA4 report sync failed', $exception);
        }
    }

    public function testCloudflareConnection(CloudflareApiService $cloudflare): void
    {
        try {
            [$values, $apiToken] = $this->cloudflareConfiguration();
            $zone = $cloudflare->zone($apiToken, (string) $values['zone_id']);

            $this->storeCloudflareStatus([
                'zone_name' => $zone['name'] ?? $values['hostname'] ?? null,
                'zone_status' => $zone['status'] ?? 'unknown',
                'development_mode' => (int) ($zone['development_mode'] ?? 0),
                'last_verified_at' => now()->toIso8601String(),
            ]);

            Notification::make()
                ->success()
                ->title('Cloudflare connection verified')
                ->body('Zone: '.($zone['name'] ?? $values['hostname']).' · Status: '.($zone['status'] ?? 'unknown'))
                ->send();
        } catch (Throwable $exception) {
            $this->cloudflareFailure('Cloudflare verification failed', $exception);
        }
    }

    public function purgeCloudflareCache(CloudflareApiService $cloudflare): void
    {
        try {
            [$values, $apiToken] = $this->cloudflareConfiguration();
            $cloudflare->purgeEverything($apiToken, (string) $values['zone_id']);

            $this->storeCloudflareStatus([
                'last_purged_at' => now()->toIso8601String(),
            ]);

            Notification::make()
                ->success()
                ->title('Cloudflare cache purged')
                ->body('The next requests will repopulate the CDN cache with fresh files.')
                ->send();
        } catch (Throwable $exception) {
            $this->cloudflareFailure('Cloudflare cache purge failed', $exception);
        }
    }

    public function syncCloudflare(CloudflareApiService $cloudflare): void
    {
        try {
            [$values, $apiToken] = $this->cloudflareConfiguration();
            $zoneId = (string) $values['zone_id'];
            $zone = $cloudflare->zone($apiToken, $zoneId);
            $settings = $cloudflare->zoneSettings($apiToken, $zoneId);
            $dnsRecords = $cloudflare->dnsRecords($apiToken, $zoneId);
            $traffic = $cloudflare->trafficAnalytics($apiToken, $zoneId);
            $summary = $traffic['summary'];
            $activeSettings = collect($settings)->filter(fn (array $setting): bool => in_array($setting['value'] ?? null, ['on', true], true))->count();

            $this->storeCloudflareStatus([
                'zone_name' => $zone['name'] ?? $values['hostname'],
                'zone_status' => $zone['status'] ?? 'unknown',
                'development_mode' => (int) ($zone['development_mode'] ?? 0),
                'dns_record_count' => count($dnsRecords),
                'active_zone_setting_count' => $activeSettings,
                'traffic_requests' => $summary['requests'],
                'traffic_page_views' => $summary['page_views'],
                'traffic_unique_visitors' => $summary['unique_visitors'],
                'traffic_cache_hit_rate' => $summary['cache_hit_rate'].'%',
                'traffic_bandwidth_saved_rate' => $summary['bandwidth_saved_rate'].'%',
                'traffic_threats' => $summary['threats'],
                'traffic_rows' => json_encode($traffic['rows'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
                'last_synced_at' => now()->toIso8601String(),
            ]);
            Notification::make()->success()->title('Cloudflare zone data synced')
                ->body("{$summary['requests']} requests · {$summary['cache_hit_rate']}% cache hit rate")->send();
        } catch (Throwable $exception) {
            $this->cloudflareFailure('Cloudflare data sync failed', $exception);
        }
    }

    /** @return array<mixed> */
    private function paymentComponents(): array
    {
        return [
            Section::make('Checkout Payment Options')->columns(3)->schema([
                Toggle::make('cod_enabled')->label('Cash on Delivery')->default(true),
                Select::make('default_gateway')->options([
                    'cod' => 'Cash on Delivery',
                    'bkash' => 'bKash',
                    'sslcommerz' => 'SSLCommerz',
                    'shurjopay' => 'ShurjoPay',
                    'aamarpay' => 'AamarPay',
                    'uddoktapay' => 'UddoktaPay',
                ])->default('cod')->required(),
                TextInput::make('currency')->default('BDT')->maxLength(3)->required(),
            ]),
            Section::make('bKash Tokenized Checkout')->columns(3)->schema([
                Toggle::make('bkash_enabled')->default(false),
                Select::make('bkash_environment')->options(['sandbox' => 'Sandbox', 'production' => 'Production'])->default('sandbox'),
                TextInput::make('bkash_username')->maxLength(255),
                $this->secretInput('bkash_password', 'bKash Password'),
                $this->secretInput('bkash_app_key', 'bKash App Key'),
                $this->secretInput('bkash_app_secret', 'bKash App Secret'),
            ]),
            Section::make('SSLCommerz')->columns(3)->schema([
                Toggle::make('sslcommerz_enabled')->default(false),
                Select::make('sslcommerz_environment')->options(['sandbox' => 'Sandbox', 'production' => 'Production'])->default('sandbox'),
                TextInput::make('sslcommerz_store_id')->maxLength(255),
                $this->secretInput('sslcommerz_store_password', 'Store Password'),
            ]),
            Section::make('Hosted Payment Gateways')->columns(3)->schema([
                Toggle::make('shurjopay_enabled')->default(false),
                TextInput::make('shurjopay_username')->maxLength(255),
                $this->secretInput('shurjopay_password', 'ShurjoPay Password'),
                TextInput::make('shurjopay_prefix')->maxLength(100),
                Toggle::make('aamarpay_enabled')->default(false),
                TextInput::make('aamarpay_store_id')->maxLength(255),
                $this->secretInput('aamarpay_signature_key', 'AamarPay Signature Key'),
                Toggle::make('uddoktapay_enabled')->default(false),
                TextInput::make('uddoktapay_base_url')->url()->maxLength(500),
                $this->secretInput('uddoktapay_api_key', 'UddoktaPay API Key'),
            ]),
        ];
    }

    /** @return array<mixed> */
    private function smsComponents(): array
    {
        return [
            Section::make('SMS Provider')->columns(2)->schema([
                Toggle::make('enabled')->default(false),
                Select::make('provider')->options([
                    'bulksmsbd' => 'BulkSMSBD',
                    'mimsms' => 'MIM SMS',
                    'ssl_wireless' => 'SSL Wireless',
                    'creative_design' => 'Creative Design',
                    'zan_communications' => 'Zan Communications BD',
                    'custom' => 'Custom HTTP API',
                ])->default('bulksmsbd')->required()->live()
                    ->afterStateUpdated(function (mixed $state, callable $set): void {
                        if ($state === 'creative_design') {
                            $set('endpoint', SmsGatewayService::CREATIVE_DESIGN_ENDPOINT);
                        }
                    }),
                TextInput::make('endpoint')->url()->maxLength(500)->columnSpanFull()
                    ->visible(fn (callable $get): bool => ! in_array($get('provider'), ['creative_design', 'zan_communications'], true)),
                TextInput::make('creative_design_endpoint')->label('Creative Design API URL')
                    ->default(SmsGatewayService::CREATIVE_DESIGN_ENDPOINT)->disabled()->dehydrated(false)->columnSpanFull()
                    ->visible(fn (callable $get): bool => $get('provider') === 'creative_design'),
                TextInput::make('sender_id')
                    ->label(fn (callable $get): string => $get('provider') === 'zan_communications' ? 'Approved Sender ID' : 'Sender ID')
                    ->maxLength(100)
                    ->visible(fn (callable $get): bool => $get('provider') !== 'creative_design'),
                TextInput::make('zan_communications_endpoint')->label('Zan Communications API URL')
                    ->default(SmsGatewayService::ZAN_COMMUNICATIONS_ENDPOINT)->disabled()->dehydrated(false)->columnSpanFull()
                    ->visible(fn (callable $get): bool => $get('provider') === 'zan_communications'),
                $this->secretInput('api_key', 'Provider API Key')
                    ->visible(fn (callable $get): bool => ! in_array($get('provider'), ['creative_design'], true)),
                $this->secretInput('creative_design_api_key', 'Creative Design API Key')
                    ->visible(fn (callable $get): bool => $get('provider') === 'creative_design'),
                $this->secretInput('admin_phone_list', 'Admin Phone List')->helperText('Comma-separated recipients; encrypted at rest.'),
            ]),
            Section::make('Automated SMS')->columns(3)->schema([
                Toggle::make('order_confirmation')->default(true),
                Toggle::make('password_reset')->default(true),
                Toggle::make('admin_new_order_alert')->default(true),
            ]),
            Section::make('Creative Design Connection Test')->columns(3)->schema([
                TextInput::make('test_phone_number')->label('Test Phone Number')->tel()->dehydrated(false)
                    ->placeholder('01700000000'),
                TextInput::make('last_test_status')->label('Last Test Status')->disabled(),
                TextInput::make('last_test_at')->label('Last Tested')->disabled(),
            ]),
        ];
    }

    /** @return array<mixed> */
    private function courierComponents(): array
    {
        return [
            Section::make('Steadfast Courier')->columns(3)->schema([
                Toggle::make('steadfast_enabled')->default(false),
                Select::make('steadfast_environment')->options(['sandbox' => 'Sandbox', 'production' => 'Production'])->default('sandbox'),
                TextInput::make('steadfast_endpoint')->url()->maxLength(500),
                $this->secretInput('steadfast_api_key', 'Steadfast API Key'),
                $this->secretInput('steadfast_secret_key', 'Steadfast Secret Key'),
            ]),
            Section::make('Pathao Courier')->columns(3)->schema([
                Toggle::make('pathao_enabled')->default(false),
                Select::make('pathao_environment')->options(['sandbox' => 'Sandbox', 'production' => 'Production'])->default('sandbox'),
                TextInput::make('pathao_endpoint')->url()->maxLength(500),
                TextInput::make('pathao_client_id')->maxLength(255),
                $this->secretInput('pathao_client_secret', 'Pathao Client Secret'),
                TextInput::make('pathao_username')->maxLength(255),
                $this->secretInput('pathao_password', 'Pathao Password'),
                $this->secretInput('pathao_access_token', 'Pathao Access Token'),
                TextInput::make('pathao_store_id')->maxLength(100),
            ]),
            Section::make('RedX Courier')->columns(3)->schema([
                Toggle::make('redx_enabled')->default(false),
                Select::make('redx_environment')->options(['sandbox' => 'Sandbox', 'production' => 'Production'])->default('sandbox'),
                TextInput::make('redx_endpoint')->url()->maxLength(500),
                $this->secretInput('redx_access_token', 'RedX Access Token'),
                TextInput::make('redx_store_id')->maxLength(100),
                TextInput::make('webhook_url')->url()->maxLength(500),
            ]),
        ];
    }

    /** @return array<mixed> */
    private function facebookCapiComponents(): array
    {
        return [
            Section::make('Meta Conversions API')->description('One secure configuration for the full website and every landing page. Enabled events are sent server-side with hashed customer matching data and queued retries.')->columns(2)->schema([
                Toggle::make('enabled')->default(false),
                TextInput::make('pixel_id')->label('Dataset / Pixel ID')->regex('/^[0-9]{5,32}$/')->maxLength(32),
                Select::make('api_version')->options(['v23.0' => 'v23.0', 'v22.0' => 'v22.0', 'v21.0' => 'v21.0'])->default('v23.0'),
                TextInput::make('test_event_code')
                    ->maxLength(100)
                    ->helperText('Only sent when META_CAPI_TEST_MODE=true. Keep that environment switch false in production.'),
                $this->secretInput('access_token', 'CAPI Access Token')->columnSpanFull(),
                CheckboxList::make('events')->options([
                    'PageView' => 'PageView',
                    'ViewContent' => 'ViewContent',
                    'AddToCart' => 'AddToCart',
                    'InitiateCheckout' => 'InitiateCheckout',
                    'AddPaymentInfo' => 'AddPaymentInfo',
                    'Purchase' => 'Purchase',
                    'OrderConfirmed' => 'Order Confirmed',
                    'OrderProcessing' => 'Order Processing',
                    'OrderShipped' => 'Order Shipped',
                    'OrderDelivered' => 'Order Delivered',
                    'OrderCancelled' => 'Order Cancelled',
                    'OrderRefunded' => 'Order Refunded',
                ])->columns(3)->columnSpanFull(),
            ]),
        ];
    }

    /** @return array<mixed> */
    private function facebookCatalogComponents(): array
    {
        return [
            Section::make('Meta Commerce Catalog')
                ->description('A secure scheduled feed keeps published products and the complete Tisilo category path synchronized. Product IDs match Pixel/CAPI content_ids for Dynamic Ads.')
                ->columns(2)
                ->schema([
                    Toggle::make('enabled')->label('Enable catalog sync')->default(false),
                    TextInput::make('catalog_id')->label('Meta Catalog ID')->regex('/^[0-9]{5,32}$/')->maxLength(32),
                    Select::make('api_version')->options(['v23.0' => 'v23.0', 'v22.0' => 'v22.0', 'v21.0' => 'v21.0'])->default('v23.0'),
                    TextInput::make('default_currency')->default('BDT')->regex('/^[A-Z]{3}$/')->maxLength(3),
                    TextInput::make('default_brand')->default('Tisilo')->maxLength(191),
                    $this->secretInput('access_token', 'Catalog Management Access Token')
                        ->helperText('Use a Meta system-user token with Catalog Management permission. It is encrypted and never included in Git or the public feed.')
                        ->columnSpanFull(),
                    TextInput::make('feed_url')->label('Secure Product & Category Feed URL')->disabled()->dehydrated(false)->columnSpanFull()
                        ->helperText('Generated after saving. Meta reads this URL; the embedded token prevents public catalog enumeration.'),
                ]),
            Section::make('Catalog Sync Status')->columns(4)->schema([
                TextInput::make('catalog_name')->disabled(),
                TextInput::make('feed_id')->label('Meta Feed ID')->disabled(),
                TextInput::make('local_feed_item_count')->label('Local Feed Items')->disabled(),
                TextInput::make('remote_product_count')->label('Meta Catalog Items')->disabled(),
                TextInput::make('last_sync_status')->disabled(),
                TextInput::make('last_verified_at')->disabled(),
                TextInput::make('last_synced_at')->disabled(),
                TextInput::make('last_upload_id')->label('Latest Upload ID')->disabled(),
            ]),
        ];
    }

    /** @return array<mixed> */
    private function facebookAutoPostComponents(): array
    {
        return [
            Section::make('Facebook Page Connection')
                ->description('Click “Get Pages from CAPI” to use the encrypted Facebook CAPI token. It must be a User Access Token with pages_show_list, pages_read_engagement and pages_manage_posts permissions. Returned Page tokens are encrypted and never shown in the browser or exported to Git.')
                ->columns(2)->schema([
                    Toggle::make('enabled')->label('Enable FB Auto Post')->default(false),
                    Toggle::make('post_on_product_publish')->label('Post when a product is first published')->default(false),
                    Select::make('page_id')->label('Facebook Page')
                        ->options(fn (): array => app(FacebookAutoPostService::class)->pageOptions())
                        ->searchable()->native(false)
                        ->helperText('Load the Pages from CAPI, then select the destination Page.'),
                    Select::make('api_version')->options(['v23.0' => 'v23.0', 'v22.0' => 'v22.0', 'v21.0' => 'v21.0'])->default('v23.0'),
                    TextInput::make('page_name')->label('Selected Page Name')->disabled(),
                    $this->secretInput('page_access_token', 'Page Access Token')
                        ->helperText('Automatically selected from the encrypted Page list. You may paste a Page token manually as a fallback.')
                        ->columnSpanFull(),
                    Textarea::make('default_message_template')->rows(5)->maxLength(2000)->columnSpanFull()
                        ->default("✨ {product_name}\n\nPrice: ৳{price}\n\nShop now: {url}")
                        ->helperText('Available placeholders: {product_name}, {price}, {url}.'),
                ]),
            Section::make('Page & Auto Post Status')->columns(4)->schema([
                TextInput::make('page_discovery_status')->label('Page Discovery')->disabled(),
                TextInput::make('pages_last_synced_at')->label('Pages Last Loaded')->disabled(),
                TextInput::make('page_verification_status')->label('Page Verification')->disabled(),
                TextInput::make('page_last_verified_at')->label('Last Verified')->disabled(),
                TextInput::make('page_link')->label('Facebook Page URL')->disabled()->columnSpan(2),
                TextInput::make('last_post_status')->label('Last Post Status')->disabled(),
                TextInput::make('last_posted_at')->label('Last Posted')->disabled(),
                TextInput::make('last_post_id')->label('Last Facebook Post ID')->disabled()->columnSpan(2),
                TextInput::make('last_post_product_id')->label('Last Product ID')->disabled(),
            ]),
        ];
    }

    /** @return array<mixed> */
    private function searchConsoleComponents(): array
    {
        return [
            Section::make('Google Search Console Connection')
                ->description('The service-account email must be added as a user of this Search Console property. The webmasters scope permits report reads and sitemap submission.')
                ->columns(2)->schema([
                    Toggle::make('search_console_enabled')->default(false),
                    TextInput::make('search_console_property_url')->label('Property URL')
                        ->regex('/^(?:https?:\/\/.+|sc-domain:[A-Za-z0-9.-]+)$/')->maxLength(500)
                        ->helperText('Example: https://www.tisilo.com/ or sc-domain:tisilo.com'),
                    TextInput::make('search_console_sitemap_url')->url()->default(fn (): string => url('/sitemap.xml'))->maxLength(500),
                    Textarea::make('search_console_service_account_json')->rows(7)->columnSpanFull()
                        ->placeholder('Leave blank to keep the encrypted service-account JSON')
                        ->helperText('Required for API sync. Stored encrypted and never exported to Git.'),
                ]),
            Section::make('Automatic Sitemap')
                ->description('The Laravel scheduler rebuilds sitemap.xml every hour. When its content changes and Search Console is configured, the new sitemap is submitted to Google automatically.')
                ->columns(4)->schema([
                    TextInput::make('sitemap_update_schedule')->label('Update Schedule')
                        ->default('Every hour')->disabled()->dehydrated(false),
                    Select::make('sitemap_change_frequency')->label('Sitemap Change Frequency')->options([
                        'always' => 'Always',
                        'hourly' => 'Hourly',
                        'daily' => 'Daily',
                        'weekly' => 'Weekly',
                        'monthly' => 'Monthly',
                    ])->default('hourly')->required(),
                    Toggle::make('sitemap_include_products')->label('Include Published Products')->default(true),
                    Toggle::make('sitemap_include_categories')->label('Include Active Categories')->default(true),
                    Toggle::make('sitemap_include_pages')->label('Include Active Pages')->default(true),
                    TextInput::make('sitemap_url_count')->label('URLs in Sitemap')->disabled(),
                    TextInput::make('sitemap_last_generated_at')->label('Last Generated')->disabled(),
                    TextInput::make('sitemap_last_changed_at')->label('Last Content Change')->disabled(),
                    TextInput::make('sitemap_last_generated_status')->label('Generation Status')->disabled()->columnSpan(2),
                    TextInput::make('sitemap_last_auto_submission_status')->label('Automatic Google Submission')->disabled()->columnSpan(2),
                ]),
            Section::make('Search Performance (last 28 days)')->columns(4)->schema([
                TextInput::make('search_console_clicks')->label('Clicks')->disabled(),
                TextInput::make('search_console_impressions')->label('Impressions')->disabled(),
                TextInput::make('search_console_ctr')->label('CTR')->disabled(),
                TextInput::make('search_console_average_position')->label('Average Position')->disabled(),
                TextInput::make('search_console_permission_level')->label('Permission')->disabled(),
                TextInput::make('search_console_last_verified_at')->label('Last Verified')->disabled(),
                TextInput::make('search_console_last_synced_at')->label('Last Synced')->disabled(),
                TextInput::make('search_console_last_sitemap_submitted_at')->label('Last Sitemap Submission')->disabled(),
                Textarea::make('search_console_top_queries')->label('Top Queries')->rows(9)->disabled()->columnSpanFull(),
                Textarea::make('search_console_product_rankings')->label('Product rankings (Web and Images)')
                    ->formatStateUsing(fn ($state): string => json_encode($state ?? [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT))
                    ->rows(9)->disabled()->columnSpanFull(),
            ]),
        ];
    }

    /** @return array<mixed> */
    private function fraudComponents(): array
    {
        return [
            Section::make('Fraud Checker Provider')
                ->description('এই configuration-ই Fraud Checker API page ব্যবহার করে। Provider protection থাকলে production hosting IP allowlist করতে হবে।')
                ->columns(2)->schema([
                    Toggle::make('enabled')->label('Enable fraud checking')->default(false),
                    Select::make('provider')->options([
                        'BD Courier' => 'BD Courier',
                        'FraudBD' => 'FraudBD',
                        'custom' => 'Custom Provider',
                    ])->default('BD Courier')->required(),
                    TextInput::make('endpoint')->label('Provider HTTPS Endpoint')->url()->regex('/^https:\/\//i')->maxLength(500)->required()->columnSpanFull(),
                    Select::make('http_method')->label('Request Method')->options(['POST' => 'POST', 'GET' => 'GET'])->default('POST')->required(),
                    Select::make('auth_type')->label('API Key Placement')->options([
                        'bearer' => 'Bearer token',
                        'header' => 'Custom header',
                        'query' => 'Query parameter',
                        'none' => 'No authentication',
                    ])->default('bearer')->required(),
                    TextInput::make('phone_field')->label('Mobile Field Name')->default('phone')->regex('/^[A-Za-z0-9_.-]+$/')->maxLength(80)->required(),
                    TextInput::make('api_key_header')->label('Custom API Key Header')->default('X-API-Key')->regex('/^[A-Za-z0-9-]+$/')->maxLength(120),
                    TextInput::make('api_key_parameter')->label('API Key Query Parameter')->default('api_key')->regex('/^[A-Za-z0-9_.-]+$/')->maxLength(120),
                    TextInput::make('timeout_seconds')->numeric()->minValue(1)->maxValue(30)->default(8),
                    TextInput::make('risk_threshold')->label('Minimum Safe Delivery Rate (%)')->numeric()->minValue(1)->maxValue(100)->default(70),
                    TextInput::make('whitelisted_server_ip')
                        ->label('Provider-whitelisted Server IP')
                        ->default(fn (): string => (string) config('services.fraud_checker.outbound_ip'))
                        ->rule('ipv4')
                        ->required()
                        ->helperText('Fraud provider-এ এই cPanel outbound IP allowlist করা আছে। এটি request header spoof করে না; provider আসল network source IP যাচাই করে।'),
                    $this->secretInput('fraud_api_key', 'Fraud API Key'),
                    $this->secretInput('duplicate_order_api_key', 'Duplicate Order API Key'),
                ]),
        ];
    }

    /** @return array<mixed> */
    private function googleAnalyticsComponents(): array
    {
        return [
            Section::make('Google Analytics 4 Event Delivery')
                ->description('Tisilo sends page, product, cart, checkout, payment, purchase and order-lifecycle events server-side. The browser tag shares the same non-personal visitor ID.')
                ->columns(2)->schema([
                    Toggle::make('enabled')->default(false),
                    Toggle::make('enhanced_ecommerce')->default(true),
                    TextInput::make('measurement_id')->label('GA4 Measurement ID')->regex('/^G-[A-Z0-9]{4,20}$/')->placeholder('G-XXXXXXXXXX'),
                    TextInput::make('stream_id')->label('Web Stream ID')->maxLength(100),
                    Toggle::make('anonymize_ip')->default(true),
                    $this->secretInput('measurement_protocol_secret', 'Measurement Protocol API Secret'),
                ]),
            Section::make('Google Analytics Data API')
                ->description('Add the service-account email as a Viewer on the GA4 property. This credential is only used to read reports back into Tisilo.')
                ->columns(2)->schema([
                    TextInput::make('property_id')->label('Numeric GA4 Property ID')->regex('/^[0-9]{4,30}$/')->maxLength(30),
                    Textarea::make('service_account_json')->label('Service-account JSON')->rows(7)->columnSpanFull()
                        ->placeholder('Leave blank to keep the encrypted service-account JSON')
                        ->helperText('Stored encrypted and excluded from Git/deployment snapshots.'),
                ]),
            Section::make('GA4 Connection & Report Status')->columns(4)->schema([
                TextInput::make('event_delivery_status')->label('Event Delivery')->disabled(),
                TextInput::make('last_event_validation_at')->label('Last Event Validation')->disabled(),
                TextInput::make('last_report_synced_at')->label('Last Report Sync')->disabled()->columnSpan(2),
                TextInput::make('report_active_users')->label('Active Users')->disabled(),
                TextInput::make('report_sessions')->label('Sessions')->disabled(),
                TextInput::make('report_event_count')->label('Events')->disabled(),
                TextInput::make('report_revenue')->label('Revenue')->prefix('৳')->disabled(),
                Textarea::make('report_rows')->label('Daily Report')->rows(9)->disabled()->columnSpanFull(),
            ]),
        ];
    }

    /** @return array<mixed> */
    private function googleTagManagerComponents(): array
    {
        return [
            Section::make('Google Tag Manager')->description('Container loading remains off until Enabled is saved and your storefront consent policy allows it.')->columns(2)->schema([
                Toggle::make('enabled')->default(false),
                TextInput::make('container_id')->regex('/^GTM-[A-Z0-9]{4,20}$/')->placeholder('GTM-XXXXXXX'),
                TextInput::make('server_container_url')->url()->maxLength(500)->columnSpanFull(),
                $this->secretInput('environment_auth', 'Environment Auth Token'),
                $this->secretInput('environment_preview', 'Environment Preview Token'),
            ]),
        ];
    }

    /** @return array<mixed> */
    private function cloudflareComponents(): array
    {
        $defaultHostname = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'www.tisilo.com';

        return [
            Section::make('Cloudflare Zone Connection')
                ->description('Create a scoped API token with Zone Read, Zone Settings Read, Analytics Read, DNS Read, and Cache Purge permissions. Cache Rules and TTL values remain controlled from the Cloudflare Dashboard.')
                ->columns(2)
                ->schema([
                    TextInput::make('zone_id')
                        ->label('Zone ID')
                        ->required()
                        ->regex('/^[a-f0-9]{32}$/i')
                        ->maxLength(32),
                    TextInput::make('hostname')
                        ->required()
                        ->default($defaultHostname)
                        ->regex('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i')
                        ->placeholder('www.tisilo.com'),
                    $this->secretInput('api_token', 'Cloudflare API Token')
                        ->helperText('Paste the token secret only. “Bearer”, Authorization headers and Global API Keys are not required. It is encrypted and excluded from Git/deployment snapshots.'),
                ]),
            Section::make('Connection & Cache Status')
                ->columns(4)
                ->schema([
                    TextInput::make('zone_name')->disabled(),
                    TextInput::make('zone_status')->disabled(),
                    TextInput::make('development_mode')->label('Development Mode (seconds)')->disabled(),
                    TextInput::make('last_verified_at')->disabled(),
                    TextInput::make('last_purged_at')->disabled(),
                    TextInput::make('last_synced_at')->label('Last Data Sync')->disabled(),
                    TextInput::make('dns_record_count')->label('DNS Records')->disabled(),
                    TextInput::make('active_zone_setting_count')->label('Active Zone Settings')->disabled(),
                    TextInput::make('traffic_requests')->label('Requests (14 days)')->disabled(),
                    TextInput::make('traffic_page_views')->label('Page Views')->disabled(),
                    TextInput::make('traffic_unique_visitors')->label('Peak Daily Visitors')->disabled(),
                    TextInput::make('traffic_threats')->label('Threats Blocked')->disabled(),
                    TextInput::make('traffic_cache_hit_rate')->label('Cache Hit Rate')->disabled(),
                    TextInput::make('traffic_bandwidth_saved_rate')->label('Bandwidth Saved')->disabled(),
                    Textarea::make('traffic_rows')->label('Daily Traffic Report')->rows(9)->disabled()->columnSpanFull(),
                ]),
        ];
    }

    /** @return array{0: array<string, mixed>, 1: string} */
    private function searchConsoleConfiguration(): array
    {
        $values = SiteSetting::valuesFor('seo');
        $serviceAccount = trim((string) (SiteSetting::secretsFor('seo')['search_console_service_account_json'] ?? ''));

        if (! filter_var($values['search_console_enabled'] ?? false, FILTER_VALIDATE_BOOL)
            || blank($values['search_console_property_url'] ?? null)
            || $serviceAccount === '') {
            throw new RuntimeException('Enable Search Console and save the property URL and service-account JSON first.');
        }

        return [$values, $serviceAccount];
    }

    /**
     * @param  array<string, mixed>  $status
     * @param  string|array<int, string>  $secretFields
     */
    private function storeIntegrationStatus(string $key, array $status, string|array $secretFields): void
    {
        SiteSetting::put($key, [...SiteSetting::valuesFor($key), ...$status]);

        $fresh = $key === 'seo' && $this->section === 'search_console'
            ? app(SitemapService::class)->settings()
            : SiteSetting::valuesFor($key);
        foreach ((array) $secretFields as $field) {
            $fresh[$field] = null;
        }
        $this->form->fill($fresh);
    }

    private function refreshSearchConsoleForm(): void
    {
        $fresh = app(SitemapService::class)->settings();
        $fresh['search_console_service_account_json'] = null;
        $this->form->fill($fresh);
    }

    private function refreshSmsForm(): void
    {
        $fresh = SiteSetting::valuesFor('sms');
        foreach ($this->secretFields() as $field) {
            $fresh[$field] = null;
        }
        $this->form->fill($fresh);
    }

    private function refreshFacebookAutoPostForm(): void
    {
        $fresh = SiteSetting::valuesFor('facebook_auto_post');
        $fresh['page_access_token'] = null;
        $this->form->fill($fresh);
    }

    private function integrationFailure(string $title, Throwable $exception): void
    {
        report($exception);

        Notification::make()->danger()->title($title)
            ->body($exception->getMessage())->persistent()->send();
    }

    private function fillMetaCatalogFeedUrl(): void
    {
        $this->data['feed_url'] = app(MetaCatalogService::class)->feedUrl()
            ?? 'Save settings to generate the secure feed URL.';
    }

    /** @return array{0: array<string, mixed>, 1: string} */
    private function cloudflareConfiguration(): array
    {
        $values = SiteSetting::valuesFor('cloudflare');
        $apiToken = (string) (SiteSetting::secretsFor('cloudflare')['api_token'] ?? '');

        if (blank($values['zone_id'] ?? null) || blank($values['hostname'] ?? null) || blank($apiToken)) {
            throw new RuntimeException('Save the Cloudflare Zone ID, hostname, and API token first.');
        }

        return [$values, $apiToken];
    }

    /** @param array<string, mixed> $status */
    private function storeCloudflareStatus(array $status): void
    {
        SiteSetting::put('cloudflare', [
            ...SiteSetting::valuesFor('cloudflare'),
            ...$status,
        ]);

        $fresh = SiteSetting::valuesFor('cloudflare');
        $fresh['api_token'] = null;
        $this->form->fill($fresh);
    }

    private function cloudflareFailure(string $title, Throwable $exception): void
    {
        $this->integrationFailure($title, $exception);
    }

    private function secretInput(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->password()
            ->revealable()
            ->autocomplete('new-password')
            ->placeholder('Leave blank to keep the saved secret')
            ->maxLength(4000);
    }
}
