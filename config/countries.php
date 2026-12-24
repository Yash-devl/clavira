<?php

// The markets Clavira ships to. This is the single source of truth: the
// checkout country selector, order emails, invoices and NRI currency display
// all read from here, so adding a market is a one-line change rather than an
// edit in four files.
//
// `currency` is the display currency for that market — it does not change what
// is charged. Razorpay settles in INR; foreign currency is shown as an
// indicative conversion only (see config/currency.php).
//
// `domestic` marks the market where GST applies. Everything else is treated as
// an export for tax purposes: zero-rated GST, with any import duty collected by
// the destination country from the recipient.
//
// `shipping` is the flat insured-shipping charge in INR, set per market with
// SHIPPING_<CODE> in the server .env. Clavira ships with BVC Logistics and
// charges BVC's rates (Vikash, 24 Dec 2026); BVC publishes no e-commerce rate
// card, so no figure is set here. Unset = nothing is charged at checkout and
// the customer is told delivery is quoted at BVC's rates and paid before
// dispatch. The old 4,500-6,500 figures were placeholders and are gone.

return [
    'default' => 'IN',

    'list' => [
        'IN' => ['name' => 'India', 'dial' => '+91', 'currency' => 'INR', 'domestic' => true, 'shipping' => env('SHIPPING_IN')],
        'AE' => ['name' => 'United Arab Emirates', 'dial' => '+971', 'currency' => 'AED', 'domestic' => false, 'shipping' => env('SHIPPING_AE')],
        'US' => ['name' => 'United States', 'dial' => '+1', 'currency' => 'USD', 'domestic' => false, 'shipping' => env('SHIPPING_US')],
        'GB' => ['name' => 'United Kingdom', 'dial' => '+44', 'currency' => 'GBP', 'domestic' => false, 'shipping' => env('SHIPPING_GB')],
        'SG' => ['name' => 'Singapore', 'dial' => '+65', 'currency' => 'SGD', 'domestic' => false, 'shipping' => env('SHIPPING_SG')],
        'AU' => ['name' => 'Australia', 'dial' => '+61', 'currency' => 'AUD', 'domestic' => false, 'shipping' => env('SHIPPING_AU')],
        'CA' => ['name' => 'Canada', 'dial' => '+1', 'currency' => 'CAD', 'domestic' => false, 'shipping' => env('SHIPPING_CA')],
    ],
];
