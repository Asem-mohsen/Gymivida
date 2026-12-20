<?php

/*
 * Pricing card copy, keyed by the plan's English name in lower case (products.name->en).
 * The cards show "who" under the name, then "lead" and exactly five "highlights".
 * :plan in "lead" is the cheaper plan's name as stored in the database.
 * A plan without an entry here falls back to its database description and first five features.
 * The full feature list lives in the comparison table, not here.
 */
return [
    'starter' => [
        'who' => 'For single gyms and studios getting started.',
        'lead' => 'Run the day-to-day:',
        'highlights' => [
            'QR & hardware check-in',
            'Memberships and classes',
            'Staff, trainer and permission roles',
            'Reports and analytics',
            'Gym scoring and your public gym page',
        ],
    ],
    'professional' => [
        'who' => 'For growing gyms with more members to manage.',
        'lead' => 'Everything in :plan, plus:',
        'highlights' => [
            'Member mobile app',
            'Cash payment management',
            'Data import from your old system',
            'Announcements and notifications',
            'Weekly performance report',
        ],
    ],
    'enterprise' => [
        'who' => 'For chains that need control across every branch.',
        'lead' => 'Everything in :plan, plus:',
        'highlights' => [
            'Corporate memberships',
            'Referrals, rewards and promotions',
            'AI assistant and custom reports',
            'Expense management',
            'Dedicated manager and on-site training',
        ],
    ],
];
