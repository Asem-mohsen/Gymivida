<?php

use App\Models\Faq;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One Arabic spelling of the brand everywhere: "جيميفيدا" (lang/ar/common.php brand_name).
 * The FAQ rows written by 2026_12_12_100000_refresh_gym_owner_faqs used "چيميڤيدا".
 * Only the Arabic question/answer text changes; the old spelling is not restored on rollback.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['question_ar', 'answer_ar'] as $column) {
            DB::table('faqs')
                ->where($column, 'like', '%چيميڤيدا%')
                ->update([
                    $column => DB::raw("REPLACE({$column}, 'چيميڤيدا', 'جيميفيدا')"),
                    'updated_at' => now(),
                ]);
        }

        Faq::forgetPublicCaches();
    }

    public function down(): void
    {
        // Spelling fix only: nothing to undo.
    }
};
