<?php

use App\Models\Faq;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rewrites the FAQs from a gym owner's point of view (content: database/data/faqs.php).
 * FAQ #5 told owners to "contact us" and wait for an emailed form; the site has a
 * self-serve 5-step registration. Other answers were checked against the code, the
 * live plans and the legal texts.
 *
 * Existing rows are matched by question_en (current or earlier wording) and updated;
 * rows not matched are inserted. Rows added later in Filament keep their content and
 * move after the refreshed list.
 */
return new class extends Migration
{
    public function up(): void
    {
        $rows = require database_path('data/faqs.php');
        $now = now();
        $handledIds = [];

        DB::transaction(function () use ($rows, $now, &$handledIds) {
            foreach ($rows as $row) {
                $questions = array_values(array_unique([...$row['match'], $row['question_en']]));
                $values = [
                    'kind' => $row['kind'],
                    'sort_order' => $row['sort_order'],
                    'question_en' => $row['question_en'],
                    'question_ar' => $row['question_ar'],
                    'answer_en' => $row['answer_en'],
                    'answer_ar' => $row['answer_ar'],
                    'documentation_type' => $row['documentation_type'] ?? null,
                    'updated_at' => $now,
                ];

                $id = DB::table('faqs')->whereIn('question_en', $questions)->orderBy('id')->value('id');

                if ($id) {
                    DB::table('faqs')->where('id', $id)->update($values);
                } else {
                    $id = DB::table('faqs')->insertGetId([...$values, 'created_at' => $now]);
                }

                $handledIds[] = $id;
            }

            $nextSort = count($rows) + 1;
            DB::table('faqs')->whereNotIn('id', $handledIds)->orderBy('sort_order')->orderBy('id')
                ->pluck('id')
                ->each(function ($id) use (&$nextSort) {
                    DB::table('faqs')->where('id', $id)->update(['sort_order' => $nextSort++]);
                });
        });

        Faq::forgetPublicCaches();
    }

    public function down(): void
    {
        $before = require database_path('data/faqs-before-2026-12-12.php');
        $added = array_column(require database_path('data/faqs.php'), 'question_en');
        $now = now();

        DB::transaction(function () use ($before, $added, $now) {
            foreach ($before as $row) {
                DB::table('faqs')->updateOrInsert(
                    ['id' => $row['id']],
                    [...collect($row)->except('id')->all(), 'updated_at' => $now]
                );
            }

            DB::table('faqs')
                ->whereNotIn('id', array_column($before, 'id'))
                ->whereIn('question_en', $added)
                ->delete();
        });

        Faq::forgetPublicCaches();
    }
};
