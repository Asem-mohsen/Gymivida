<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\FaqKind;
use App\Models\Faq;
use Illuminate\Support\Collection;

/**
 * The 8 questions on the home page. The question text is the home page's own
 * (lang/{locale}/homepage.php, faq.questions); the answer is the FAQ table's, so an
 * answer edited in Filament changes here and on /faq together.
 *
 * Rows are found by kind (the generated free-trial answer) or by the start of their
 * English question, because the FAQ table has no stable key. A row that can't be
 * found is left out rather than shown with a made-up answer.
 */
final class HomeFaqs
{
    /** Home key => FaqKind, or the start of the English question in the FAQ table. */
    public const ITEMS = [
        'free_trial' => FaqKind::FreeTrial,
        'try_first' => 'Can I try Gymivida before I register',
        'billing' => 'Monthly or yearly',
        'import' => 'Can I bring my existing members and data',
        'languages' => 'Does Gymivida work in Arabic and English',
        'mobile_app' => 'Is there a mobile app',
        'data' => "Who owns my gym's data",
        'cancel' => 'Can I cancel at any time',
    ];

    /**
     * @param  Collection<int, Faq>  $faqs  every FAQ, as HomeController already loads them
     * @return Collection<string, Faq>  home key => FAQ row, in ITEMS order
     */
    public static function pick(Collection $faqs): Collection
    {
        $picked = collect();

        foreach (self::ITEMS as $key => $match) {
            $faq = $faqs->first(fn (Faq $faq) => $match instanceof FaqKind
                ? $faq->kind === $match
                : str_starts_with(self::normalize((string) $faq->question_en), self::normalize($match)));

            if ($faq !== null) {
                $picked->put($key, $faq);
            }
        }

        return $picked;
    }

    private static function normalize(string $text): string
    {
        return mb_strtolower(str_replace(['’', '‘'], "'", trim($text)));
    }
}
