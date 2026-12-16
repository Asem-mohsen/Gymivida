<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Cloudflare Turnstile on the contact form (keys from the Cloudflare dashboard).
    'turnstile' => [
        'enabled' => (bool) env('TURNSTILE_ENABLED', false),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Gym Platform (Website B)
    |--------------------------------------------------------------------------
    |
    | Authoritative gym registration processing lives on the gym platform.
    | This marketing site submits registrations server-to-server.
    | Never expose GYM_PLATFORM_API_KEY to the browser.
    |
    */
    'gym_platform' => [
        'url' => env('GYM_PLATFORM_URL', 'https://gymivida.com'),
        'api_key' => env('GYM_PLATFORM_API_KEY'),
        'timeout' => env('GYM_PLATFORM_TIMEOUT', 30),
        // "Continue with Google/Facebook" on the register form. OAuth runs on the gym
        // platform; keep this off until the platform's social-registration API is live.
        'social_registration' => [
            'enabled' => (bool) env('SOCIAL_REGISTRATION_ENABLED', false),
            'providers' => ['google', 'facebook'],
        ],
        // "Try Interactive Demo" (/{locale}/demo). The platform builds a read-only demo
        // dashboard; this site only collects the form and redirects to the one-time launch URL.
        'demo' => [
            // Optional overrides so the demo can be tested against another platform
            // (e.g. https://dev.gymivida.com) before it reaches gymivida.com. Empty = use
            // GYM_PLATFORM_URL / GYM_PLATFORM_API_KEY.
            'url' => env('DEMO_PLATFORM_URL'),
            'api_key' => env('DEMO_PLATFORM_API_KEY'),
            // Header holding the visitor's real IP if a CDN/proxy sits in front of this site
            // (e.g. CF-Connecting-IP). Empty = the connecting IP, which is correct for plain nginx.
            'client_ip_header' => env('DEMO_CLIENT_IP_HEADER'),
            'options_cache_seconds' => 3600,
        ],
        // GET /api/v1/gym-registrations/options ("How did you hear about Gymivida?").
        'registration_options_cache_seconds' => 3600,
    ],

    /*
    |--------------------------------------------------------------------------
    | Marketing attribution, consent, GA4 and Meta Pixel
    |--------------------------------------------------------------------------
    |
    | gv_attr (first/last touch) is captured by App\Http\Middleware\CaptureAttribution and sent
    | with the demo and registration API calls. Links to gymivida.com go through
    | /out/gymivida, which signs the touches with attribution_link_secret (shared with
    | gymivida.com, never sent to the browser).
    |
    */
    'marketing' => [
        // Same ID on both sites (on staging: the gymivida.com staging property) so the
        // cross-domain linker joins the sessions.
        'ga4_measurement_id' => env('GA4_MEASUREMENT_ID'),
        // Old property, kept for a 30-day overlap. After ga4_legacy_until (Y-m-d, inclusive)
        // it is no longer loaded and gets no events: then remove it from the env and this file.
        'ga4_legacy_measurement_id' => env('GA4_LEGACY_MEASUREMENT_ID'),
        'ga4_legacy_until' => env('GA4_LEGACY_UNTIL'),
        // Also verifies incoming ?gv_at= tokens from gymivida.com (CaptureAttribution).
        // Empty = gv_at is ignored completely (no merge, no redirect).
        'attribution_link_secret' => env('ATTRIBUTION_LINK_SECRET'),
        // How long an incoming gv_at token stays valid, in seconds.
        'attribution_link_ttl' => (int) env('ATTRIBUTION_LINK_TTL', 3600),
        // Also send attribution + consent with POST gym-registrations/{ref}/submit (the draft
        // calls always send them). Off until gymivida.com confirms /submit accepts them.
        'attribution_on_submit' => (bool) env('ATTRIBUTION_ON_SUBMIT', false),
        // B2B dataset. Off until the consent policy is approved; even when on, it loads only
        // after the visitor chooses "Analytics + marketing". No advanced matching.
        'meta_pixel_enabled' => (bool) env('META_PIXEL_ENABLED', false),
        'meta_pixel_id' => env('META_PIXEL_ID'),
    ],

];
