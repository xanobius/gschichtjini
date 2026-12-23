<?php

namespace App\Rules;

use App\Services\AudioInspector;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** The form state holds a path chosen by the browser, so make sure it is really one of our uploads. */
class StoredAudio implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (is_array($value) ? $value : [['path' => $value]] as $file) {
            if (! app(AudioInspector::class)->isValidPath($file['path'] ?? null)) {
                $fail(__('admin.upload.missing_file'));

                return;
            }
        }
    }
}
