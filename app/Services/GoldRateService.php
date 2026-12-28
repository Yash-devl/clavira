<?php

namespace App\Services;

use App\Models\GoldRate;
use App\Support\GoldFeed;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fetches and publishes the day's gold rate.
 *
 * Two callers share this logic: the scheduled clavira:gold-rate-fetch command,
 * and the storefront's lazy freshness check (ensureFresh), which exists because
 * shared hosting gives no guarantee the scheduler cron is actually running —
 * without it the ticker silently shows the same rate forever, which is exactly
 * the bug this class was extracted to fix.
 */
class GoldRateService
{
    private const GRAMS_PER_TROY_OUNCE = 31.1034768;

    /** How long a failed/successful lazy attempt suppresses the next one. */
    private const ATTEMPT_COOLDOWN_MINUTES = 60;

    /** 24kt per gram, INR: outside this a fetched figure is a mistake. */
    private const MIN_PLAUSIBLE_24K = 4000;

    private const MAX_PLAUSIBLE_24K = 40000;

    /**
     * The storefront's guarantee: called on gold-rate reads, publishes today's
     * rate if the latest row is from an earlier day. Never throws, never takes
     * more than a few seconds, and never runs more than once per cooldown
     * window no matter how many visitors hit a stale page at once.
     */
    public function ensureFresh(): void
    {
        // Staff-entered rates only until the IBJA feed is switched on. The last
        // entered rate keeps showing, with its date, which is the honest state.
        if (! $this->autoFetchEnabled()) {
            return;
        }

        // The rate day starts at 2:00 am IST (the scheduled run). A rate
        // published since then, fetched or entered by staff, is today's: staff
        // entries are never overwritten by the feed on the same rate day.
        $latest = GoldRate::latest_rate();

        if ($latest && $latest->effective_at && $latest->effective_at->gte(GoldFeed::dayStart())) {
            return;
        }

        // One attempt per window, cluster-safe via the cache lock. Everyone
        // else proceeds with the stale-but-dated rate immediately.
        if (! Cache::add('gold-rate:lazy-attempt', now()->toIso8601String(), now()->addMinutes(self::ATTEMPT_COOLDOWN_MINUTES))) {
            return;
        }

        try {
            $rates = $this->fetchRates(timeout: 5);

            if ($rates !== null) {
                $this->publishRates($rates);
            }
        } catch (\Throwable $e) {
            Log::warning('Lazy gold-rate refresh failed', ['error' => $e->getMessage()]);
        }
    }

    /** Whether the scheduled job and the storefront may fetch a rate at all. */
    public function autoFetchEnabled(): bool
    {
        $url = GoldFeed::url();

        // goldprice.org's international spot ran ~13-14% below the Indian
        // (IBJA) benchmark, so it may never feed the site again, whatever the
        // .env says (Vikash, 24 Dec 2026: IBJA only).
        return GoldFeed::enabled()
            && $url !== ''
            && ! str_contains(strtolower($url), 'goldprice.org');
    }

    /**
     * The day's per-gram rates for every karat, keyed rate_24k … rate_14k.
     *
     * IBJA publishes its own figure for each purity, and those are not exactly
     * 24kt × fineness (on 18 Dec 2026: 999 at 12,497 but 916 at 11,448, where
     * the fineness ratio gives 11,459). So when the feed lists purities, each
     * one is taken as published; only a feed with a single 24kt figure falls
     * back to deriving the rest.
     */
    public function fetchRates(int $timeout = 15): ?array
    {
        $response = $this->request($timeout);

        if ($response === null) {
            return null;
        }

        $json = $response->json();

        if (is_array($json) && ($spot = $this->extractIndicative($json)) !== null) {
            $rates = GoldRate::fromPure($spot) + ['source' => 'indicative'];
        } elseif (is_array($json) && isset($json['xau'])) {
            $rates = null; // an xaus.com reply that is stale or not in INR per gram
        } elseif (is_array($json) && ($byPurity = $this->extractPurities($json)) !== null) {
            $rates = $byPurity;
        } elseif (is_array($json) && ($perGram = $this->extractMetalsDev($json)) !== null) {
            $rates = GoldRate::fromPure($perGram);
        } else {
            $rate24k = $this->parseSingle($response);
            $rates = $rate24k === null ? null : GoldRate::fromPure($rate24k);
        }

        if ($rates === null) {
            GoldFeed::record('failed', 'The feed answered, but no gold rate could be read from it.');

            return null;
        }

        // Absolute plausibility: 24kt gold per gram in rupees. Anything outside
        // this band is a unit or parsing mistake, never a real Indian rate.
        $r24 = (float) ($rates['rate_24k'] ?? 0);
        if ($r24 < self::MIN_PLAUSIBLE_24K || $r24 > self::MAX_PLAUSIBLE_24K) {
            Log::warning('Gold rate fetch implausible', ['rate_24k' => $r24]);
            GoldFeed::record('rejected', 'The feed gave 24kt at Rs '.$r24.' per gram, which is not a plausible Indian rate, so it was not used.', $r24);

            return null;
        }

        return $rates;
    }

    /**
     * xaus.com spot ({"xau":{"price":…,"currency":"INR","unit":"gram"},
     * "data_state":{"status":"fresh"}}) is the international price. The Indian
     * benchmark (IBJA) is that price plus import duty, before GST, so the
     * duty is added and nothing else: 18-24 Dec 2026 it matched IBJA's 999
     * rate within about 1%. Refuses a stale or non-INR-per-gram reply.
     */
    private function extractIndicative(array $json): ?float
    {
        $price = data_get($json, 'xau.price');
        if (! is_numeric($price) || $price <= 0
            || strtoupper((string) data_get($json, 'xau.currency')) !== 'INR'
            || strtolower((string) data_get($json, 'xau.unit')) !== 'gram') {
            return null;
        }

        $state = data_get($json, 'data_state.status');
        if ($state !== null && $state !== 'fresh') {
            Log::warning('Indicative gold price is stale', ['status' => $state]);

            return null;
        }

        return round((float) $price * (1 + (float) config('clavira.gold_rate.import_duty', 0.15)), 2);
    }

    /**
     * metals.dev (latest or authority endpoint, asked for currency=INR):
     * {"status":"success","currency":"INR","unit":"g","metals"|"rates":{"ibja_gold":…}}.
     * Prefers the IBJA figure (PM, then AM), then a plain gold figure. Returns
     * 24kt per gram, or null when the shape, currency or unit is not usable.
     */
    private function extractMetalsDev(array $json): ?float
    {
        $map = $json['metals'] ?? $json['rates'] ?? null;
        if (! is_array($map)) {
            return null;
        }

        $currency = strtoupper((string) ($json['currency'] ?? 'INR'));
        if ($currency !== 'INR') {
            Log::warning('Gold rate feed not in INR', ['currency' => $currency]);

            return null;
        }

        $ibja = strtolower((string) ($json['authority'] ?? '')) === 'ibja';
        $order = $ibja ? ['gold_pm', 'gold_am', 'gold', 'ibja_gold'] : ['ibja_gold_pm', 'ibja_gold_am', 'ibja_gold'];
        $value = null;
        foreach ($order as $key) {
            if (is_numeric($map[$key] ?? null) && $map[$key] > 0) {
                $value = (float) $map[$key];
                break;
            }
        }
        if ($value === null) {
            return null;
        }

        $unit = strtolower((string) ($json['unit'] ?? $json['units'] ?? ''));
        $perGram = match (true) {
            in_array($unit, ['g', 'gram', 'grams'], true) => $value,
            in_array($unit, ['kg', 'kilogram'], true) => $value / 1000,
            in_array($unit, ['toz', 'oz', 'ounce', 'troy_ounce'], true) => $value / self::GRAMS_PER_TROY_OUNCE,
            in_array($unit, ['10g', '10 g', 'tola'], true) => $unit === 'tola' ? $value / 11.6638 : $value / 10,
            // Unit not stated: accept per gram or per 10 g only when one of them
            // is plainly an Indian 24kt rate; otherwise refuse rather than guess.
            $value >= self::MIN_PLAUSIBLE_24K && $value <= self::MAX_PLAUSIBLE_24K => $value,
            $value / 10 >= self::MIN_PLAUSIBLE_24K && $value / 10 <= self::MAX_PLAUSIBLE_24K => $value / 10,
            default => null,
        };

        return $perGram === null ? null : round($perGram, 2);
    }

    /**
     * Today's 24kt per-gram INR quote from the configured feed, or null.
     *
     * Understands these shapes:
     *  - an IBJA-style feed listing purities (the 999 figure is used)
     *  - goldprice.org: {items:[{curr:"INR", xauPrice: <per OUNCE>}]}
     *  - a JSON feed with a recognisable 24kt key (per gram or per 10g)
     *  - an HTML page with a "24 Carat ... 73,500"-style figure
     */
    public function fetchCurrent(int $timeout = 15): ?float
    {
        $rates = $this->fetchRates($timeout);

        return $rates['rate_24k'] ?? null;
    }

    private function request(int $timeout): ?\Illuminate\Http\Client\Response
    {
        $url = GoldFeed::url();

        if ($url === '' || str_contains(strtolower($url), 'goldprice.org')) {
            return null;
        }

        try {
            $response = Http::timeout($timeout)
                ->retry(2, 300, throw: false)
                ->withHeaders([
                'Accept' => 'application/json, text/html',
                'User-Agent' => 'ClaviraGoldRate/1.0 (+https://clavira.in)',
            ])
            ->get(GoldFeed::requestUrl());
        } catch (\Throwable $e) {
            // Never log the request URL: it can carry the API key.
            Log::error('Gold rate fetch failed', ['url' => $url, 'error' => class_basename($e)]);
            GoldFeed::record('failed', 'The feed could not be reached.');

            return null;
        }

        if (! $response->successful()) {
            Log::error('Gold rate fetch bad status', ['url' => $url, 'status' => $response->status()]);
            GoldFeed::record('failed', 'The feed answered with error '.$response->status().'.');

            return null;
        }

        return $response;
    }

    private function parseSingle(\Illuminate\Http\Client\Response $response): ?float
    {
        $json = $response->json();

        // goldprice.org: INR per troy ounce, so the per_10g flag does not apply.
        $perOunce = is_array($json) ? data_get($json, 'items.0.xauPrice') : null;
        if (is_numeric($perOunce) && data_get($json, 'items.0.curr') === 'INR') {
            return round($perOunce / self::GRAMS_PER_TROY_OUNCE, 2);
        }

        $rate = $this->extractRate($response->body(), $json);

        if ($rate === null) {
            Log::error('Gold rate fetch unparseable', ['url' => config('clavira.gold_rate.source_url')]);

            return null;
        }

        return config('clavira.gold_rate.per_10g', true) ? $rate / 10 : $rate;
    }

    /**
     * Publish a 24kt per-gram rate as today's row (one row per calendar day).
     *
     * Applies the max_move sanity guard unless $force: refusing to publish is
     * always safer than publishing a wrong rate — a stale rate is visibly dated
     * on the page, a wrong one is not. Returns null when the guard refuses.
     */
    public function publish(float $rate24k, bool $force = false): ?GoldRate
    {
        return $rate24k > 0 ? $this->publishRates(GoldRate::fromPure($rate24k), $force) : null;
    }

    /**
     * Publish a full set of per-gram rates (rate_24k … rate_14k) as today's row.
     * The sanity guard is measured on the 24kt figure.
     */
    public function publishRates(array $rates, bool $force = false): ?GoldRate
    {
        $rate24k = (float) ($rates['rate_24k'] ?? 0);

        if ($rate24k <= 0) {
            return null;
        }

        $last = GoldRate::latest_rate();

        if ($last && $last->rate_24k > 0 && ! $force) {
            $move = abs($rate24k - $last->rate_24k) / $last->rate_24k;

            // The guard can only meaningfully defend a RECENT baseline. Measured
            // against a stale one it becomes a ratchet that locks itself shut:
            // live sat on 7450 from 2026-07-15 for five months because every
            // catch-up towards ~12,400 was a ~66% move and got refused — and
            // refusing kept the baseline stale, which kept it refusing. Widen
            // the band by the baseline's age, so a day-on-day feed glitch is
            // still caught (1 day = the configured 20%) while a recovery after
            // an outage gets through instead of being locked out forever.
            //
            // ponytail: linear in days, deliberately crude — a stale baseline is
            // not worth defending precisely. If a tighter band is ever wanted,
            // check against an absolute plausible range rather than the last row.
            $days = max(1, (int) abs($last->effective_at?->diffInDays(now()) ?? 1));
            $max = (float) config('clavira.gold_rate.max_move', 0.20) * $days;

            if ($move > $max) {
                GoldFeed::record('rejected', sprintf(
                    'The feed gave 24kt at Rs %s per gram, %.0f%% away from the last rate (Rs %s); the limit is %.0f%%. Not used. Check it and enter the rate by hand if it is right.',
                    $rate24k, $move * 100, $last->rate_24k, $max * 100,
                ), $rate24k);
                Log::warning('Gold rate publish rejected by sanity check', [
                    'fetched' => $rate24k,
                    'last' => $last->rate_24k,
                    'move' => $move,
                    'max_allowed' => $max,
                    'baseline_age_days' => $days,
                ]);

                return null;
            }
        }

        // The rate's day is India's calendar day (the 2:00 am IST run would
        // otherwise be dated the day before, in UTC).
        $today = Carbon::today(GoldFeed::TIMEZONE);
        // A staff-entered row is never overwritten: a fetched rate becomes a
        // new row instead, and the staff figure stays in the history.
        $existing = GoldRate::whereDate('rate_date', $today->toDateString())
            ->where('source', '!=', 'manual')
            ->orderByDesc('id')->first();

        $payload = array_merge(GoldRate::fromPure($rate24k), array_filter(
            array_intersect_key($rates, array_flip(['rate_22k', 'rate_18k', 'rate_14k'])),
            fn ($v) => is_numeric($v) && $v > 0,
        )) + [
            'source' => $rates['source'] ?? config('clavira.gold_rate.source', 'ibja'),
            'rate_date' => $today->toDateString(),
            // Always set explicitly. effective_at is the table's first TIMESTAMP
            // column, so it carries ON UPDATE current_timestamp() — leaving it
            // out of an update lets the database rewrite it behind our back.
            'effective_at' => now(),
        ];

        $existing ? $existing->update($payload) : $existing = GoldRate::create($payload);

        $fresh = $existing->fresh();

        GoldFeed::record('published', 'Published 24kt at Rs '.$rate24k.' per gram for '.$today->toDateString().'.', $rate24k);

        // Gold-rate alerts this rate meets go out now (one message each).
        try {
            app(RateAlertService::class)->run($fresh);
            app(RateAlertService::class)->weekly($fresh);
        } catch (\Throwable $e) {
            Log::warning('Rate alerts failed after publish', ['error' => $e->getMessage()]);
        }

        return $fresh;
    }

    /**
     * Read an IBJA-style list of purities from a JSON feed: any keys naming
     * 999 (or 995), 916, 750 and 585, flat or nested, e.g. {"Gold999": 124970,
     * "Gold916": 114480, ...} or {"rates":[{"purity":"999","rate":12497}, ...]}.
     * Silver keys are ignored. Returns null unless at least 999 and 916 are found.
     */
    private function extractPurities(array $json): ?array
    {
        $found = [];
        $flat = \Illuminate\Support\Arr::dot($json);

        // Shape 1: purity in the key name.
        foreach ($flat as $key => $value) {
            if (! is_numeric($value) || stripos($key, 'silver') !== false) {
                continue;
            }
            if (preg_match('/(?<![0-9])(999|995|916|750|585)(?![0-9])/', (string) $key, $m)) {
                $found[$m[1]] ??= (float) $value;
            }
        }

        // Shape 2: a list of {purity: "999", rate: 12497} entries.
        foreach ($flat as $key => $value) {
            if (! preg_match('/^(.*\.)?(purity|karat|carat)$/i', $key, $m) || ! is_scalar($value)) {
                continue;
            }
            $prefix = $m[1] ?? '';
            if (stripos((string) ($flat[$prefix.'metal'] ?? ''), 'silver') !== false) {
                continue;
            }
            $rate = $flat[$prefix.'rate'] ?? $flat[$prefix.'price'] ?? null;
            if (is_numeric($rate) && preg_match('/(999|995|916|750|585)/', (string) $value, $p)) {
                $found[$p[1]] ??= (float) $rate;
            }
        }

        $fine = $found['999'] ?? $found['995'] ?? null;
        if ($fine === null || ! isset($found['916'])) {
            return null;
        }

        $divisor = config('clavira.gold_rate.per_10g', true) ? 10 : 1;
        $rates = ['rate_24k' => $fine / $divisor, 'rate_22k' => $found['916'] / $divisor];
        if (isset($found['750'])) {
            $rates['rate_18k'] = $found['750'] / $divisor;
        }
        if (isset($found['585'])) {
            $rates['rate_14k'] = $found['585'] / $divisor;
        }

        return array_map(fn ($v) => round($v, 2), $rates);
    }

    private function extractRate(string $body, ?array $json): ?float
    {
        if (is_array($json)) {
            foreach (['rate_24k', '24k', 'gold_24k', 'fine_gold', 'rate', 'price'] as $key) {
                $found = data_get($json, $key);
                if (is_numeric($found)) {
                    return (float) $found;
                }
            }
        }

        // e.g. "24 Carat ... 73,500" / "Gold 999 ... 73500.00"
        $patterns = [
            '/24\s*(?:carat|kt|k)\b[^0-9]{0,60}([0-9][0-9,]{3,})/i',
            '/\b999\b[^0-9]{0,60}([0-9][0-9,]{3,})/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $body, $m)) {
                $value = (float) str_replace(',', '', $m[1]);
                if ($value > 0) {
                    return $value;
                }
            }
        }

        return null;
    }

    private function rateDay(GoldRate $rate): Carbon
    {
        return Carbon::parse($rate->rate_date ?? $rate->effective_at);
    }
}
