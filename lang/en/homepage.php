<?php

/*
 * Copy for the home page (resources/views/index.blade.php and resources/views/home/*).
 * Source: the "Homepage (EN)" artboard of the homepage redesign canvas.
 * Prices, plan names, feature names and tooltips, compare statuses and FAQ answers are NOT here:
 * they come from the database, like on /pricing, /compare and /faq.
 */
return [
    'nav' => [
        'label' => 'Main',
        'product' => 'Product',
        'pricing' => 'Pricing',
        'compare' => 'Compare',
        'faq' => 'FAQ',
        'book_demo' => 'Book a demo',
        'contact' => 'Contact',
        'register' => 'Register your gym',
        'menu' => 'Menu',
    ],

    'hero' => [
        'title' => 'Your whole gym in one system.',
        'text' => 'Memberships, QR check-in, payments, trainers and every branch in one place. See who\'s in, who\'s paid and who\'s due for renewal, without spreadsheets.',
        'cta_demo' => 'See it working in 2 minutes',
        'cta_trial' => 'Start free for :days days',
        'cta_note' => 'The demo needs no email, phone or password.',
        'image_alt' => 'The Gymivida dashboard with total members, visits, active subscriptions, revenue and new sign-ups, top classes and recent members.',
    ],

    'facts' => [
        'label' => 'Key facts',
        'trial_title' => ':days days free',
        'trial_text' => 'No card. No payment until day :next.',
        'languages_title' => 'Arabic and English',
        'languages_text' => 'Your staff and members pick the language.',
        'checkin_title' => 'QR check-in',
        'checkin_text' => 'Members scan in. You see who\'s on the floor.',
        'branches_title' => '1 to unlimited branches',
        'branches_text' => 'Every location in one account.',
    ],

    'front_desk' => [
        'title' => 'What your front desk stops doing by hand',
        'text' => 'Most gyms run on a notebook, a spreadsheet and a WhatsApp group. Gymivida replaces all three.',
        'items' => [
            ['title' => 'Checking who\'s allowed in', 'text' => 'A member scans their QR code. Expired or frozen memberships are flagged at the door, not found a month later.'],
            ['title' => 'Chasing renewals', 'text' => 'See who\'s due this week, renew in two taps, and freeze or resume a membership without recalculating dates.'],
            ['title' => 'Counting the cash drawer', 'text' => 'Every payment, cash or not, is tied to a member and a staff account. Reports export to PDF and CSV.'],
            ['title' => 'Juggling trainer schedules', 'text' => 'Assign classes, set who can see what with staff roles, and track each trainer\'s sessions.'],
            ['title' => 'Calling each branch for numbers', 'text' => 'Compare branches by city, staff and member activity from one dashboard.'],
        ],
    ],

    'product' => [
        'title' => 'Look inside before you sign up',
        'tabs_label' => 'Product areas',
        'tabs' => [
            'dashboard' => [
                'tab' => 'Dashboard',
                'title' => 'One control panel',
                'text' => 'Attendance, revenue and trainer activity as it happens, with filters for any branch or date.',
                'bullets' => ['Live data', 'KPIs and charts', 'Saved filters'],
            ],
            'memberships' => [
                'tab' => 'Memberships',
                'title' => 'Memberships and billing',
                'text' => 'Active plans, renewals, freeze requests and payments, all tied to your billing.',
                'bullets' => ['Auto renewal', 'Payment tracking', 'Freeze and resume'],
            ],
            'trainers' => [
                'tab' => 'Trainers',
                'title' => 'Trainers and staff',
                'text' => 'Schedules, class assignments and performance for every trainer, with roles that limit what each person sees.',
                'bullets' => ['Scheduling', 'Trainer profiles', 'Performance reports'],
            ],
            'reports' => [
                'tab' => 'Reports',
                'title' => 'Reports',
                'text' => 'Member activity, income and trainer performance, filtered how you need and exported in one click.',
                'bullets' => ['PDF and CSV exports', 'Custom filters', 'KPI analysis'],
            ],
            'branches' => [
                'tab' => 'Branches',
                'title' => 'Every branch',
                'text' => 'Run all locations from one account and compare them by city, staff and member engagement.',
                'bullets' => ['Central control', 'Area-based scoring', 'Branch analytics'],
            ],
        ],
        'demo_title' => 'See how it looks with your gym\'s name on it',
        'demo_text' => 'Enter a gym name, your name and your country. You get the real Gymivida dashboard filled with sample members, classes, revenue and two branches. No email, phone or password.',
        'demo_cta' => 'Open the real demo',
    ],

    'pricing' => [
        'title' => 'Plans and prices',
        'text' => 'Every plan is free for :days days, with no card. Prices are in Egyptian pounds.',
        'billing_period' => 'Billing period',
        'monthly' => 'Monthly',
        'yearly' => 'Yearly',
        'save' => 'Save :percent%',
        'note_yearly' => 'Billed once a year. You save :percent% compared with paying monthly.',
        'note_monthly' => 'Billed every month. Switch to yearly to save :percent%.',
        'table_caption' => 'Gymivida plans compared: price, billing and every feature',
        'compare_plans' => 'Compare plans',
        'most_popular' => 'Most popular',
        // Under each plan name, keyed by the plan's English name in lower case
        'who' => [
            'starter' => 'Small gyms and studios',
            'professional' => 'Growing gyms',
            'enterprise' => 'Chains with many branches',
        ],
        'price_row' => 'Price per month',
        'billing_row' => 'Billing',
        'billed_yearly' => ':amount a year',
        'billed_monthly' => 'Billed monthly',
        'feature_info' => 'What :feature includes',
        'start_free_trial' => 'Start free trial',
        'start_free_trial_plan' => 'Start free trial: :plan',
        'scroll_hint' => 'Scroll sideways to see every plan.',
    ],

    'compare' => [
        'title' => 'How Gymivida compares',
        'text' => 'An honest look against spreadsheets, paper records and traditional gym software. We mark what we do, what we do partly, and what we don\'t do yet.',
        'summary_label' => 'Gymivida across the areas we compare',
        'summary' => [
            'available' => 'Available',
            'partial' => 'Partly',
            'planned' => 'Planned',
        ],
        'out_of' => 'Out of the :total areas gym owners ask us about most.',
        'table_caption' => 'Gymivida compared with spreadsheets, paper and traditional gym software',
        'col_area' => 'Area',
        'col_gymivida' => 'Gymivida',
        'col_spreadsheet' => 'Spreadsheets',
        'col_manual' => 'Paper and manual',
        'col_traditional' => 'Traditional software',
        'status' => [
            'available' => 'Available',
            'partial' => 'Partly',
            'planned' => 'Planned',
            'not_supported' => 'Not supported',
            'varies' => 'Varies by vendor',
        ],
        // Row labels, keyed by the comparison row's key (Filament → Comparison Rows)
        'rows' => [
            'member_management' => 'Member management',
            'branch_management' => 'Branch management',
            'qr_check_in' => 'QR check-in',
            'online_payments' => 'Online payments',
            'roles_permissions' => 'Staff roles and permissions',
            'financial_reporting' => 'Financial reporting',
            'mobile_applications' => 'Mobile app',
            'multi_language' => 'Arabic and English',
            'membership_marketplace' => 'Gym discovery and online booking',
            'multi_currency' => 'Multi-currency',
        ],
        'link_spreadsheets' => 'Gymivida vs spreadsheets',
        'link_traditional' => 'Gymivida vs traditional gym management',
        'link_competitors' => 'Gymivida vs other gym software',
        'link_all' => 'See all :total areas',
    ],

    'faq' => [
        'title' => 'Questions gym owners ask',
        'text' => 'Something else on your mind? :all or :ask.',
        'read_all' => 'Read all questions',
        'ask_us' => 'ask us',
        // The 8 questions shown on the home page; answers come from the FAQ table (App\Support\HomeFaqs)
        'questions' => [
            'free_trial' => 'Do you offer a free trial?',
            'try_first' => 'Can I try Gymivida before I register?',
            'billing' => 'Monthly or yearly: how does billing work?',
            'import' => 'Can I bring my existing members and data?',
            'languages' => 'Does Gymivida work in Arabic and English?',
            'mobile_app' => 'Is there a mobile app?',
            'data' => 'Who owns my gym\'s data, and is it safe?',
            'cancel' => 'Can I cancel at any time?',
        ],
    ],

    'book' => [
        'title' => 'Book a live demo',
        'text' => 'Pick a time that works for you and see Gymivida in a live walkthrough with our team.',
        'details_label' => 'Demo details',
        'length' => 'Length',
        'length_value' => '30 minutes',
        'with' => 'With',
        'with_value' => 'The Gymivida team',
        'cost' => 'Cost',
        'cost_value' => 'Free',
        'self_serve' => 'Rather look on your own first? :link.',
        'self_serve_link' => 'Try the interactive demo',
        'calendar_label' => 'Booking calendar',
    ],

    'contact' => [
        'title' => 'Contact us',
        'text' => 'Whether you run one gym or a growing network, our team can help with setup, questions and moving from your old system.',
        'email' => 'Email',
        'phone' => 'Phone',
        'office' => 'Office',
        'form_title' => 'Send us a message',
        'full_name' => 'Full name',
        'email_address' => 'Email address',
        'phone_number' => 'Phone number',
        'subject' => 'Subject',
        'message' => 'Message',
        'required' => 'required',
        'privacy' => 'We use these details only to reply to you. See our :privacy.',
        'send' => 'Send message',
        'sending' => 'Sending...',
    ],

    'footer' => [
        'tagline' => 'Gym management software for gyms and chains in Arabic and English.',
        'product' => 'Product',
        'compare' => 'Compare Gymivida',
        'legal' => 'Legal',
        'copyright' => '© Gymivida. Operated by Pyraven Software Solutions, Commercial Registration No. 271331, Cairo, Egypt.',
    ],
];
