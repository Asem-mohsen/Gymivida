<?php

// /compare pages. Table rows live in the database (Filament → Comparison Rows);
// this file holds the page copy around them. Only state what Gymivida does today.
return [
    'breadcrumb' => 'Compare',
    'nav' => 'Compare',
    'home_section' => [
        'subtitle' => 'Compare',
        'title' => 'How Gymivida Compares',
        'text' => 'Still on spreadsheets, paper or older gym software? See an honest, feature-by-feature comparison, including what we don\'t do yet.',
        'cta' => 'See all comparisons',
    ],

    'status' => [
        'available' => 'Available',
        'partial' => 'Partially available',
        'planned' => 'Planned',
        'not_supported' => 'Not supported',
        'varies' => 'Varies by vendor',
    ],
    'legend_title' => 'How to read these tables',
    'legend' => [
        'available' => 'Works today in the product.',
        'partial' => 'Works with limits, explained in the note.',
        'planned' => 'On the roadmap, not available yet.',
        'not_supported' => 'Not offered.',
        'varies' => 'Depends on the product you choose.',
    ],

    'col' => [
        'feature' => 'Feature',
        'gymivida' => 'Gymivida',
        'spreadsheet' => 'Spreadsheets',
        'manual' => 'Paper & manual',
        'traditional' => 'Traditional software',
        'question' => 'Question to ask any vendor',
        'gymivida_answer' => 'Gymivida\'s answer',
    ],
    'plans_label' => 'Included in:',
    'all_plans' => 'All plans',
    'plan_limit' => 'up to :count',
    'table_caption' => 'Feature comparison: :title',
    'reviewed_note' => 'Gymivida statuses reflect the features in our current plans. Categories such as "spreadsheets" or "traditional software" describe typical setups, not a specific product.',
    'empty' => 'The comparison table is being updated. Please check back shortly or contact us.',

    'cta' => [
        'title' => 'See it with your own gym\'s name on it',
        'text' => 'Open the real dashboard with sample data in two minutes, talk it through with our team, or start your trial today.',
        'try_demo' => 'Try Interactive Demo',
        'book_demo' => 'Book a Demo',
        'start_trial' => 'Start Free :days-Day Trial',
        'start_trial_generic' => 'Start Free Trial',
        'no_payment' => 'No payment upfront. Payments start only after your trial ends.',
    ],

    'related_title' => 'More comparisons',
    'see_comparison' => 'Read the comparison',
    'see_pricing' => 'See plans and pricing',
    'see_faq' => 'Read the FAQ',

    'hub' => [
        'title' => 'Compare Gymivida',
        'intro' => 'An honest look at how Gymivida compares with spreadsheets, paper records, traditional gym software and other vendors. We mark what we do, what we do partly, and what we don\'t do yet.',
        'summary_title' => 'Gymivida at a glance',
        'summary_text' => 'Across the :total areas gym owners ask us about most:',
        'pages_title' => 'Choose a comparison',
        'matrix_title' => 'Everything side by side',
        'matrix_text' => 'Every area we compare, against each way of running a gym. Open a comparison above for the full notes and what to do next.',
        'method_title' => 'How we built these comparisons',
        'method_text' => 'Gymivida\'s column comes from the features in our current plans, and the plan names under each row update automatically when plans change. We don\'t rate named competitors: their features and prices change, and you should hear them from the vendor. Where a category of tools has no single answer, we say "varies by vendor".',
    ],

    'cards' => [
        'compare_spreadsheets' => [
            'title' => 'Gymivida vs spreadsheets',
            'text' => 'For gyms running members and payments in Excel or Google Sheets.',
        ],
        'compare_traditional' => [
            'title' => 'Gymivida vs traditional gym management',
            'text' => 'For gyms on paper registers or older desktop gym software.',
        ],
        'compare_competitors' => [
            'title' => 'Gymivida vs other gym software',
            'text' => 'What sets Gymivida apart, and the questions to ask any vendor.',
        ],
    ],

    'spreadsheets' => [
        'title' => 'Gymivida vs Spreadsheets',
        'intro' => 'Most gyms start with Excel or Google Sheets, and for a while it works. Here is where spreadsheets start to cost you time and money, and what changes when you move to Gymivida.',
        'pains_title' => 'Where spreadsheets break down',
        'pains' => [
            ['icon' => 'bi-calendar-x', 'title' => 'Expiry dates slip', 'text' => 'Nobody gets a reminder when a membership runs out, so members keep training unpaid or leave without a renewal conversation.'],
            ['icon' => 'bi-files', 'title' => 'Several versions of the truth', 'text' => 'One file per branch, a copy on reception\'s laptop and another on the owner\'s phone. Totals never quite match.'],
            ['icon' => 'bi-unlock', 'title' => 'Everyone can change everything', 'text' => 'Whoever opens the sheet can edit or delete payments. There is no record of who changed what.'],
            ['icon' => 'bi-phone', 'title' => 'Members can\'t do anything themselves', 'text' => 'No online booking, no online payment, no QR check-in. Every action goes through your staff.'],
        ],
        'table_title' => 'Feature by feature',
        'table_text' => 'Gymivida compared with a typical gym spreadsheet.',
        'enough_title' => 'When a spreadsheet is still enough',
        'enough_text' => 'If you run a single small studio with a handful of members, pay-at-the-door classes and no staff, a well-kept spreadsheet can do the job. Gymivida starts to pay off once you have staff, recurring memberships to renew, more than one branch, or members who expect to book and pay online.',
        'switch_title' => 'Moving your spreadsheet into Gymivida',
        'switch_text' => 'Every plan includes free onboarding support. On Professional and Enterprise, the data import tool brings your existing members across, so you don\'t start from scratch.',
    ],

    'traditional' => [
        'title' => 'Gymivida vs Traditional Gym Management',
        'intro' => 'Paper registers and older desktop gym software both run plenty of gyms. This page compares them with Gymivida area by area, including the places where traditional software already does a good job.',
        'two_title' => 'Two kinds of "traditional"',
        'manual_title' => 'Paper & manual',
        'manual_text' => 'Membership cards, sign-in sheets, receipt books and a notebook of expiry dates. Cheap to start, but it depends on the people who keep it, and it doesn\'t add up by itself.',
        'software_title' => 'Traditional gym software',
        'software_text' => 'Software installed on a reception computer, often bought per branch. Good at the basics; online booking, Arabic support and multi-branch views vary from one vendor to another.',
        'table_title' => 'Feature by feature',
        'table_text' => 'Gymivida compared with paper-based management and with traditional gym software in general.',
        'diff_title' => 'What works differently in Gymivida',
        'diffs' => [
            ['icon' => 'bi-globe2', 'title' => 'Runs in the browser', 'text' => 'Open the dashboard from any computer, from any branch. Nothing to install on the reception PC.'],
            ['icon' => 'bi-arrow-repeat', 'title' => 'Updates included', 'text' => 'All plans include regular updates and free onboarding support.'],
            ['icon' => 'bi-translate', 'title' => 'Arabic and English', 'text' => 'The dashboard and member-facing pages work in Arabic, right to left, and in English.'],
            ['icon' => 'bi-people', 'title' => 'Members take part', 'text' => 'Members can find your gym, book classes and pay online, and check in with a QR code.'],
        ],
        'switch_title' => 'Switching from your current system',
        'switch_text' => 'Free onboarding support comes with every plan. Professional and Enterprise include the data import tool. Enterprise adds on-site training for your team and a dedicated account manager.',
    ],

    'competitors' => [
        'title' => 'Gymivida vs Other Gym Management Software',
        'intro' => 'You are probably comparing several gym platforms. Rather than score other products on features we can\'t check, here is what makes Gymivida different and the questions that separate one vendor from another.',
        'why_title' => 'Why we don\'t rate competitors by name',
        'why_text' => 'Software changes every month. A table that marks another company\'s features would go out of date quickly and might be unfair to them. Ask each vendor the questions below and compare their answers with ours.',
        'diff_title' => 'What sets Gymivida apart',
        'diffs' => [
            ['icon' => 'bi-translate', 'title' => 'Built for Arabic-speaking gyms', 'text' => 'Arabic and English throughout, right to left, with gym details and policies in both languages.'],
            ['icon' => 'bi-arrow-left-right', 'title' => 'Membership resale & transfer', 'text' => 'Members can pass on unused membership time, and you can charge a transfer fee. Included in every plan.'],
            ['icon' => 'bi-shield-check', 'title' => 'Versioned gym policies', 'text' => 'Members agree to your refund, freeze and house rules before paying, and you keep each version they agreed to.'],
            ['icon' => 'bi-geo-alt', 'title' => 'Gym discovery', 'text' => 'Users find gyms on Gymivida by area and score, see classes and book, so the platform can bring you new members.'],
            ['icon' => 'bi-hourglass-split', 'title' => 'Long free trial, nothing upfront', 'text' => 'A :days-day free trial on every plan. Payments start only after the trial ends.'],
            ['icon' => 'bi-display', 'title' => 'Try before you talk to sales', 'text' => 'The interactive demo opens the real dashboard with sample data under your gym\'s name. No sign-up needed.'],
        ],
        'diff_trial_generic' => 'A free trial on every plan. Payments start only after the trial ends.',
        'table_title' => 'Questions to ask any gym software vendor',
        'table_text' => 'Take this list to every demo. Gymivida\'s answers are in the right-hand column.',
        'fit_title' => 'When Gymivida may not be the right fit yet',
        'fit_text' => 'We\'d rather tell you now:',
        'fit_items' => [
            'Your gyms need to bill in a currency other than Egyptian pounds today. Gymivida runs in EGP; multi-currency is on our roadmap.',
            'You need member community and chat features right away. Gymivida has announcements, a blog, groups and referrals today; a member community and gym chats are planned.',
            'You want to sell products online now. The Gymivida Shop and a shop for each gym are planned, not available yet.',
            'You need a member mobile app on the Starter plan. The app is included from Professional.',
        ],
    ],
];
