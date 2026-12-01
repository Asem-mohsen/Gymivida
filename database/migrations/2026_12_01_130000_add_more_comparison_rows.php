<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the second batch of /compare rows (shop, community chats, services,
 * offers, corporate, referrals, branding, gym page, AI assistant, machines,
 * cloud access, support), marks multi-currency as planned, and re-orders all
 * rows to match database/data/comparison_rows.php. Safe on fresh installs,
 * where the create migration already inserted everything.
 */
return new class extends Migration
{
    private const NEW_KEYS = [
        'services_management', 'offers_promotions', 'corporate_memberships', 'referral_rewards',
        'community_chats', 'gym_shop', 'branding', 'gym_website_analytics', 'ai_assistant',
        'machine_management', 'cloud_access', 'support_onboarding',
    ];

    private const UPDATED = [
        'multi_currency' => ['gymivida_status', 'gymivida_note_en', 'gymivida_note_ar'],
        'community_features' => ['gymivida_note_en', 'gymivida_note_ar'],
    ];

    public function up(): void
    {
        $now = now();
        $rows = require database_path('data/comparison_rows.php');

        foreach ($rows as $i => $row) {
            $exists = DB::table('comparison_rows')->where('key', $row['key'])->exists();

            if (! $exists && in_array($row['key'], self::NEW_KEYS, true)) {
                DB::table('comparison_rows')->insert(array_merge($row, [
                    'sort_order' => $i + 1,
                    'is_active' => true,
                    'feature_keys' => json_encode($row['feature_keys']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]));

                continue;
            }

            $update = ['sort_order' => $i + 1];
            foreach (self::UPDATED[$row['key']] ?? [] as $field) {
                $update[$field] = $row[$field];
                $update['updated_at'] = $now;
            }
            DB::table('comparison_rows')->where('key', $row['key'])->update($update);
        }
    }

    public function down(): void
    {
        DB::table('comparison_rows')->whereIn('key', self::NEW_KEYS)->delete();
        DB::table('comparison_rows')->where('key', 'multi_currency')->update([
            'gymivida_status' => 'not_supported',
            'gymivida_note_en' => 'Gyms run in Egyptian pounds (EGP) today. The interactive demo can show other currencies, but real gyms cannot switch currency yet.',
            'gymivida_note_ar' => 'تعمل الجيمات حاليًا بالجنيه المصري. يمكن للعرض التفاعلي إظهار عملات أخرى، لكن لا يمكن للجيمات الفعلية تغيير العملة بعد.',
        ]);
    }
};
