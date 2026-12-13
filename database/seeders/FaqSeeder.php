<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    /** Fresh installs only. Content: database/data/faqs.php; edit live FAQs in Filament. */
    public function run(): void
    {
        if (Faq::query()->exists()) {
            return;
        }

        foreach (require database_path('data/faqs.php') as $row) {
            unset($row['match']);
            Faq::query()->create($row);
        }
    }
}
