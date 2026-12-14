<?php

use App\Models\Faq;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Brings the live FAQs in line with database/data/faqs.php (2026-12-14):
 * - "How do I register my gym?": 3 steps (Owner, Gym, More details), the logo is optional
 *   and an initials logo is created when none is uploaded;
 * - "pricing page" instead of "pricing section on the homepage";
 * - Arabic answers without tashkeel (wording unchanged; this is the only change to the
 *   approval-time and trial-end answers).
 *
 * A row is updated only if it still holds the 2026-12-12 text (sha1 below). A row edited
 * in Filament since then is left alone and logged, so nobody's edit is overwritten.
 * The 2026-12-12 text is in git (database/data/faqs.php at eb08385); down() does nothing.
 */
return new class extends Migration
{
    /** question_en => sha1 of [question_ar, answer_en, answer_ar] as published on 2026-12-12. */
    private const PREVIOUS = [
        'How do I register my gym on Gymivida?' => 'a5e10b61352130683929c6d986511a4837e7c001',
        'Do I have to pay or add a card to sign up? What happens when the trial ends?' => '94ee1ec19057dae2e57aa283ab664580932faa24',
        'Can I try Gymivida before I register?' => '1a2d9923b3e2aa68ec1715253ca9a59625816a51',
        'What can I manage with Gymivida?' => 'd3194ee40ccf56a3aafc977f3dddfeb179474588',
        'Monthly or yearly: how does billing work, and can I change plans?' => '4a16fc606f19b118d73bf884145a43600ef58cfa',
        'Can members find my gym and book online?' => 'd22bda4661c7c4d565ed2845c81438b4e2da2b12',
        'How do member payments work? Does Gymivida take a commission?' => 'b51525cfa4f747fb7548c8b09c40a290fdee3748',
        'Who owns my gym\'s data, and is it safe?' => '15c683f26b93d56ea9644e5257d9ce2ae7eb2d90',
        'Can I cancel at any time?' => '18f0014f1714af8b35cf836d9826280f8ca1c836',
        'Can I get a refund?' => 'ad2b7468b101818d1cffba51f90d174ff5d1c080',
    ];

    public function up(): void
    {
        $rows = collect(require database_path('data/faqs.php'))->keyBy('question_en');
        $now = now();

        DB::transaction(function () use ($rows, $now) {
            foreach (self::PREVIOUS as $question => $previousHash) {
                $row = $rows->get($question);
                $current = DB::table('faqs')->where('question_en', $question)->orderBy('id')->first();

                if (! $row || ! $current) {
                    continue;
                }

                if (self::hash((array) $current) !== $previousHash) {
                    Log::warning('FAQ edited since 2026-12-12, not updated by migration', ['id' => $current->id, 'question_en' => $question]);

                    continue;
                }

                DB::table('faqs')->where('id', $current->id)->update([
                    'question_ar' => $row['question_ar'],
                    'answer_en' => $row['answer_en'],
                    'answer_ar' => $row['answer_ar'],
                    'updated_at' => $now,
                ]);
            }
        });

        Faq::forgetPublicCaches();
    }

    public function down(): void
    {
        // Content-only and forward-only: the previous text is in git history.
    }

    private static function hash(array $row): string
    {
        return sha1(json_encode([$row['question_ar'], $row['answer_en'], $row['answer_ar']], JSON_UNESCAPED_UNICODE));
    }
};
