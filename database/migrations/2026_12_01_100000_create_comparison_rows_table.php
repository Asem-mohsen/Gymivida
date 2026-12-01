<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comparison_rows', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->json('feature_keys')->nullable();

            $table->string('dimension_en');
            $table->string('dimension_ar');
            $table->text('description_en')->nullable();
            $table->text('description_ar')->nullable();

            $table->string('gymivida_status', 20);
            $table->text('gymivida_note_en')->nullable();
            $table->text('gymivida_note_ar')->nullable();

            foreach (['spreadsheet', 'manual', 'traditional'] as $alt) {
                $table->string("{$alt}_status", 20);
                $table->text("{$alt}_note_en")->nullable();
                $table->text("{$alt}_note_ar")->nullable();
            }

            $table->text('vendor_question_en')->nullable();
            $table->text('vendor_question_ar')->nullable();

            $table->timestamps();
        });

        $now = now();
        $rows = require database_path('data/comparison_rows.php');

        foreach ($rows as $i => $row) {
            DB::table('comparison_rows')->insert(array_merge($row, [
                'sort_order' => $i + 1,
                'is_active' => true,
                'feature_keys' => json_encode($row['feature_keys']),
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('comparison_rows');
    }
};
