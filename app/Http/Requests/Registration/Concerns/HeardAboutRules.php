<?php

declare(strict_types=1);

namespace App\Http\Requests\Registration\Concerns;

use App\Services\HeardAboutOptions;
use Illuminate\Validation\Rule;

/** "How did you hear about Gymivida?": optional, one of the platform's option values. */
final class HeardAboutRules
{
    public static function rules(): array
    {
        $options = app(HeardAboutOptions::class);
        $values = $options->values();

        return [
            'heard_about' => ['nullable', 'string', $values !== [] ? Rule::in($values) : 'regex:/^[a-z0-9_]{1,40}$/'],
            'heard_about_other' => ['nullable', 'string', 'max:' . $options->otherMaxLength()],
        ];
    }
}
