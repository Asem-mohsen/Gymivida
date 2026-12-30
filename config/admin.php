<?php

return [

    // Who may open the admin panel and Horizon: ADMIN_PANEL_EMAILS=first@example.com,second@example.com
    // Empty means nobody.
    'emails' => array_values(array_filter(array_map(
        fn (string $email) => mb_strtolower(trim($email)),
        explode(',', (string) env('ADMIN_PANEL_EMAILS', '')),
    ))),

    // Two-factor sign-in must be set up before the panel opens.
    'require_two_factor' => (bool) env('ADMIN_REQUIRE_TWO_FACTOR', env('APP_ENV') === 'production'),

];
