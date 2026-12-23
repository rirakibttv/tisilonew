<?php

namespace App\Services;

use App\Models\VisitorEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SeoOverviewReportService
{
    public function __construct(private BotTrafficControlService $botTrafficControl) {}

    /** @return array<string, mixed> */
    public function report(int $period, string $platform = 'all'): array
    {
        $period = in_array($period, [1, 7, 30, 90], true) ? $period : 7;
        $platform = in_array($platform, ['all', 'facebook', 'google'], true) ? $platform : 'all';
        $from = now('Asia/Dhaka')->subDays($period - 1)->startOfDay();
        $to = now('Asia/Dhaka')->endOfDay();
        $periodBase = VisitorEvent::query()->whereBetween('occurred_at', [$from->copy()->utc(), $to->copy()->utc()]);
        $botBase = (clone $periodBase)->whereRaw('LOWER(traffic_source) = ?', ['bot']);
        $base = (clone $periodBase)->where(function (Builder $query): void {
            $query->whereNull('traffic_source')
                ->orWhereRaw('LOWER(traffic_source) <> ?', ['bot']);
        });

        if ($platform !== 'all') {
            $base = $this->platformQuery($base, $platform);
        }

        $counts = (clone $base)->selectRaw('event_type, COUNT(*) as aggregate')
            ->groupBy('event_type')
            ->pluck('aggregate', 'event_type')
            ->map(fn ($value): int => (int) $value);
        $visitors = (clone $base)->distinct()->count('visitor_id');
        $purchases = $counts->get('purchase', 0);
        $metrics = [
            'events' => (clone $base)->count(),
            'visitors' => $visitors,
            'page_views' => $counts->get('page_view', 0),
            'product_views' => $counts->get('product_view', 0),
            'add_to_cart' => $counts->get('add_to_cart', 0),
            'checkouts' => $counts->get('initiate_checkout', 0),
            'purchases' => $purchases,
            'revenue' => (float) (clone $base)->where('event_type', 'purchase')->sum('value'),
            'conversion_rate' => $visitors > 0 ? round(($purchases / $visitors) * 100, 2) : 0,
        ];

        $localDate = DB::connection()->getDriverName() === 'sqlite'
            ? "DATE(occurred_at, '+6 hours')"
            : 'DATE(DATE_ADD(occurred_at, INTERVAL 6 HOUR))';
        $dailyRaw = (clone $base)
            ->selectRaw("{$localDate} as event_date, COUNT(*) as events, COUNT(DISTINCT visitor_id) as visitors, SUM(CASE WHEN event_type = 'purchase' THEN 1 ELSE 0 END) as purchases, SUM(CASE WHEN event_type = 'purchase' THEN value ELSE 0 END) as revenue")
            ->groupBy(DB::raw($localDate))
            ->orderBy('event_date')
            ->get()
            ->keyBy('event_date');
        $daily = collect(range(0, $period - 1))->map(function (int $offset) use ($from, $dailyRaw): array {
            $date = $from->copy()->addDays($offset)->toDateString();
            $row = $dailyRaw->get($date);

            return [
                'date' => $date,
                'label' => $from->copy()->addDays($offset)->format('d M'),
                'events' => (int) ($row->events ?? 0),
                'visitors' => (int) ($row->visitors ?? 0),
                'purchases' => (int) ($row->purchases ?? 0),
                'revenue' => (float) ($row->revenue ?? 0),
            ];
        });

        $campaigns = (clone $base)
            ->selectRaw("COALESCE(NULLIF(traffic_campaign, ''), 'No campaign (Direct / Organic)') as campaign, COUNT(DISTINCT visitor_id) as visitors, SUM(CASE WHEN event_type = 'purchase' THEN 1 ELSE 0 END) as purchases, SUM(CASE WHEN event_type = 'purchase' THEN value ELSE 0 END) as revenue")
            ->groupBy('campaign')
            ->orderByDesc('visitors')
            ->limit(12)
            ->get();
        $mediums = (clone $base)
            ->selectRaw("COALESCE(NULLIF(traffic_medium, ''), 'direct / unknown') as medium, COUNT(DISTINCT visitor_id) as visitors")
            ->groupBy('medium')
            ->orderByDesc('visitors')
            ->limit(8)
            ->get();
        $topPages = (clone $base)->whereIn('event_type', ['page_view', 'product_view'])
            ->whereNotNull('path')
            ->selectRaw('path, COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors')
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(10)
            ->get();
        $devices = (clone $base)
            ->selectRaw("COALESCE(device_type, 'unknown') as device, COUNT(DISTINCT visitor_id) as visitors")
            ->groupBy('device')
            ->pluck('visitors', 'device')
            ->map(fn ($value): int => (int) $value);
        $recentEvents = (clone $base)->with('product:id,name')->latest('occurred_at')->limit(20)->get();
        $sourceSummaries = $this->sourceSummaries(clone $periodBase);
        $botTraffic = (clone $botBase)
            ->selectRaw("COALESCE(NULLIF(traffic_campaign, ''), 'Unidentified Bot') as bot_name, COALESCE(NULLIF(traffic_medium, ''), 'Other Bot') as bot_category, COUNT(*) as requests, COUNT(DISTINCT visitor_id) as visitors, COUNT(DISTINCT path) as pages, MAX(occurred_at) as last_seen")
            ->groupBy('bot_name', 'bot_category')
            ->orderByDesc('requests')
            ->limit(20)
            ->get();
        $abnormalThreshold = max(1, (int) config('security.bot_traffic.abnormal_requests_per_hour', 120));
        $lastHour = now('UTC')->subHour();
        $botSources = (clone $botBase)
            ->selectRaw("COALESCE(NULLIF(traffic_campaign, ''), 'Unidentified Bot') as bot_name, COALESCE(NULLIF(traffic_medium, ''), 'Other Bot') as bot_category, ip_hash, COUNT(*) as requests, COUNT(DISTINCT path) as pages, SUM(CASE WHEN occurred_at >= ? THEN 1 ELSE 0 END) as requests_last_hour, MAX(occurred_at) as last_seen", [$lastHour])
            ->groupBy('bot_name', 'bot_category', 'ip_hash')
            ->orderByDesc('requests_last_hour')
            ->orderByDesc('requests')
            ->limit(50)
            ->get()
            ->each(function (VisitorEvent $source) use ($abnormalThreshold): void {
                $source->setAttribute('requests_last_hour', (int) $source->requests_last_hour);
                $source->setAttribute('is_abnormal', (int) $source->requests_last_hour >= $abnormalThreshold);
                $source->setAttribute('bot_blocked', $this->botTrafficControl->botIsBlocked((string) $source->bot_name));
                $source->setAttribute('ip_blocked', $this->botTrafficControl->ipHashIsBlocked($source->ip_hash));
                $source->setAttribute('ip_label', $this->botTrafficControl->maskedFingerprint($source->ip_hash));
            });
        $botMetrics = [
            'requests' => (clone $botBase)->count(),
            'visitors' => (clone $botBase)->distinct()->count('visitor_id'),
            'types' => (clone $botBase)->distinct()->count('traffic_campaign'),
            'abnormal_sources' => $botSources->where('is_abnormal', true)->count(),
        ];

        return compact(
            'period', 'from', 'to', 'platform', 'metrics', 'counts', 'daily',
            'campaigns', 'mediums', 'topPages', 'devices', 'recentEvents', 'sourceSummaries',
            'botTraffic', 'botSources', 'botMetrics', 'abnormalThreshold',
        );
    }

    /** @return array<string, array<string, float|int>> */
    public function sourceSummaries(Builder $base): array
    {
        $summaries = [];
        foreach (['facebook', 'google'] as $platform) {
            $query = $this->platformQuery(clone $base, $platform);
            $visitors = (clone $query)->distinct()->count('visitor_id');
            $purchases = (clone $query)->where('event_type', 'purchase')->count();
            $summaries[$platform] = [
                'visitors' => $visitors,
                'purchases' => $purchases,
                'revenue' => (float) (clone $query)->where('event_type', 'purchase')->sum('value'),
                'conversion_rate' => $visitors > 0 ? round(($purchases / $visitors) * 100, 2) : 0,
            ];
        }

        return $summaries;
    }

    public function platformQuery(Builder $query, string $platform): Builder
    {
        return $query->where(function (Builder $filter) use ($platform): void {
            if ($platform === 'facebook') {
                $filter->whereIn(DB::raw('LOWER(traffic_source)'), ['facebook', 'fb', 'instagram', 'meta', 'facebook_ads'])
                    ->orWhere('click_source', 'facebook')
                    ->orWhere('referrer_host', 'like', '%facebook.%')
                    ->orWhere('referrer_host', 'like', '%instagram.%')
                    ->orWhere('referrer_host', 'like', '%fb.com%');
            } else {
                $filter->whereIn(DB::raw('LOWER(traffic_source)'), ['google', 'google_ads', 'adwords'])
                    ->orWhere('click_source', 'google')
                    ->orWhere('referrer_host', 'like', '%google.%')
                    ->orWhere('referrer_host', 'like', '%googleadservices.%');
            }
        });
    }
}
