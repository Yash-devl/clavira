<?php

// Brand contact + engagement settings, surfaced to the storefront via /api/home.

return [
    // WhatsApp business number in international format WITHOUT '+' or spaces,
    // e.g. 919812345678. Leave blank to hide the floating WhatsApp button.
    'whatsapp' => env('CLAVIRA_WHATSAPP', '919000000000'),

    'phone' => env('CLAVIRA_PHONE', '+91 90000 00000'),
    // Not shown until Vikash confirms a mailbox (24 Dec 2026: "keep a placeholder blank").
    'email' => env('CLAVIRA_EMAIL'),
    // Social pages and the store address. Blank until Vikash sends the real ones:
    // the footer's Social row and "Find a Store" only appear once set.
    'instagram' => env('CLAVIRA_INSTAGRAM'),
    'facebook' => env('CLAVIRA_FACEBOOK'),
    'youtube' => env('CLAVIRA_YOUTUBE'),
    'x' => env('CLAVIRA_X'),
    'store_address' => env('CLAVIRA_STORE_ADDRESS'),

    // Automated gold-rate ingestion (clavira:gold-rate-fetch + the storefront's
    // lazy freshness check in GoldRateService::ensureFresh).
    'gold_rate' => [
        // OFF until the IBJA subscription is active (website plan, Dec 2026).
        // The old source, goldprice.org's international spot price, ran about
        // 13% below the Indian benchmark (IBJA), so it is no longer fetched.
        // While this is off, the storefront shows the rate staff enter in
        // Admin → Settings, with its date. To switch the IBJA feed on, set
        // GOLD_RATE_SOURCE_URL to the subscription's URL and
        // GOLD_RATE_AUTO_FETCH=true in the server .env.
        'auto_fetch' => (bool) env('GOLD_RATE_AUTO_FETCH', false),

        // Where to read the day's quote from. GoldRateService understands an
        // IBJA-style feed that lists each purity (999 / 916 / 750 / 585), a JSON
        // feed with a 24kt key, goldprice.org's per-ounce shape and an HTML
        // page. Blank means nothing is fetched even if auto_fetch is on.
        'source_url' => env('GOLD_RATE_SOURCE_URL', ''),

        // Key for the feed, if it needs one (added as api_key=… or in place of
        // {key} in the URL). Admin > Settings can store one instead.
        'api_key' => env('GOLD_RATE_API_KEY', ''),

        // Vikash, 28 Dec 2026: "use closest benchmark from free sites". With no
        // licensed feed set, the daily run uses xaus.com's free international
        // spot price in rupees (commercial use allowed; it asks for a link) plus
        // India's import duty, labelled "indicative". Checked 18-24 Dec 2026
        // against IBJA's published 999 rate: within about 1%, typically 0.4%.
        'indicative' => (bool) env('GOLD_RATE_INDICATIVE', true),
        'indicative_url' => 'https://xaus.com/api/v1/spot?currency=INR&unit=gram',

        // Customs duty on gold: 10% basic + 5% AIDC = 15% from 13 May 2026
        // (Notifications 15/2026 and 16/2026-Customs). Change it here if the
        // government changes the duty; it is applied to the indicative rate only.
        'import_duty' => (float) env('GOLD_RATE_IMPORT_DUTY', 0.15),

        // Label written to gold_rates.source so a fetched row is distinguishable
        // from a staff-entered one ("manual").
        'source' => env('GOLD_RATE_SOURCE', 'ibja'),

        // Most Indian feeds quote per 10 grams; we store per gram.
        'per_10g' => (bool) env('GOLD_RATE_PER_10G', true),

        // Refuse to publish a quote that moves more than this fraction away from
        // the last known rate. A bad scrape must never reprice the storefront.
        'max_move' => (float) env('GOLD_RATE_MAX_MOVE', 0.20),
    ],

    // Indicative FX for NRI price display (clavira:fx-fetch + FxService).
    // Keyless feed, base INR. Display only — every order still charges INR.
    'fx' => [
        'source_url' => env('FX_SOURCE_URL', 'https://open.er-api.com/v6/latest/INR'),
    ],

    // GST rate on jewellery. The single source of truth — this figure was
    // previously hardcoded in three places (CartController, CheckoutController,
    // PriceBreakup.jsx) and only applies to domestic (Indian) orders; exports
    // are zero-rated with duties collected at the destination.
    'gst_rate' => (float) env('CLAVIRA_GST_RATE', 0.03),

    // The pricing engine (App\Services\PricingService). Website plan, step 2.
    'pricing' => [
        // OFF until the owners have compared old and new prices for every
        // product (php artisan clavira:price-compare) and approved the switch.
        // While off, the cart charges base_price + variant delta as before and
        // product pages keep their fixed prices.
        'engine' => (bool) env('PRICING_ENGINE', false),

        // Making charge as a percentage of metal value, when neither the
        // product nor its range sets one. "12% for every range until you set
        // a different figure."
        'default_making_pct' => (float) env('PRICING_MAKING_PCT', 12),

        // BIS hallmarking fee per article (₹75 gold since Sept 2026, ₹35 silver).
        'hallmark_fee' => [
            'gold' => (float) env('PRICING_HALLMARK_GOLD', 75),
            'silver' => (float) env('PRICING_HALLMARK_SILVER', 35),
        ],

        // Price hold once payment starts, in minutes.
        'lock_minutes' => (int) env('PRICING_LOCK_MINUTES', 15),

        // Diamond rate chart, ₹ per carat, by origin then a "colour clarity"
        // key, e.g. 'natural' => ['EF VVS' => 95000]. EMPTY until the owners
        // supply it: a diamond piece without a rate shows "Price on request".
        // A product's own diamond_rate_per_ct wins over the chart.
        'diamond_chart' => [
            'natural' => [],
            'lab_grown' => [],
        ],
    ],

    // Ranges. Each product belongs to one; the range sets its making charge
    // (null = pricing.default_making_pct). `public` false keeps the name off
    // the storefront until the trademark is cleared. `collection` is the
    // closest existing Edit: its pieces show on the range page until products
    // are given a range of their own.
    'ranges' => [
        'clavira' => ['name' => 'Clavira', 'making_pct' => null, 'public' => true, 'collection' => null, 'holds' => 'Natural diamonds, silver and everything outside a range'],
        'noorvira' => ['name' => 'Noorvira', 'making_pct' => null, 'public' => true, 'collection' => 'solitaire-edit', 'holds' => 'Lab-grown solitaires'],
        // Until pieces are given a range, Hemvira shows the site's 22kt plain-gold pieces.
        'hemvira' => ['name' => 'Hemvira', 'making_pct' => null, 'public' => true, 'collection' => null, 'holds' => '22kt plain gold', 'match' => ['diamond_type' => 'none', 'default_purity' => 22]],
        'taravira' => ['name' => 'Taravira', 'making_pct' => null, 'public' => true, 'collection' => 'nri-fusion-edit', 'holds' => 'NRI fusion travel pieces'],
        'rajvira' => ['name' => 'Rajvira', 'making_pct' => null, 'public' => true, 'collection' => 'heritage-kundan-edit', 'holds' => 'Jadau Kundan'],
        'navira' => ['name' => 'Navira', 'making_pct' => null, 'public' => true, 'collection' => 'bridal-edit', 'holds' => 'Bridal'],
        'powermark' => ['name' => 'Powermark', 'making_pct' => null, 'public' => true, 'collection' => null, 'holds' => 'Professional brooches'],
    ],
];
