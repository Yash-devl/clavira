<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline response hardening.
 *
 * Deliberately does NOT send a Content-Security-Policy. The host already
 * injects `Content-Security-Policy: upgrade-insecure-requests` in front of the
 * app, and browsers enforce the INTERSECTION of every CSP header on a response -
 * so a second, half-tuned policy here would silently combine with that one. The
 * origins a real policy has to admit are listed in docs/ADMIN-ACCESS-AND-DEPLOY.md;
 * getting it wrong breaks Razorpay, which is the one thing on this site that
 * must never break.
 *
 * ponytail: five static headers, no config file. Flipping any of them is a
 * one-word edit and a deploy is ~1 minute, so a toggle would be ceremony.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->add([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',

            // camera=(self) is NOT optional - resources/js/components/JewelleryTryOn.jsx
            // calls getUserMedia, and omitting camera here would kill the try-on.
            // `payment` is left unrestricted on purpose: checkout.razorpay.com is
            // third-party code and may use the Payment Request API internally.
            'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=()',

            // Sent unconditionally rather than behind $request->secure(). The app
            // sits behind the host's proxy and Laravel trusts no proxy by default,
            // so secure() can read false on a request the client made over HTTPS -
            // which would mean never sending this at all. Browsers are required to
            // ignore an STS header delivered over plain http, so the
            // unconditional form is both safe and proxy-independent.
            //
            // No includeSubDomains (the subdomains in use here are not known to all
            // be HTTPS) and no preload (that one is genuinely hard to undo).
            'Strict-Transport-Security' => 'max-age=31536000',
        ]);

        return $response;
    }
}
