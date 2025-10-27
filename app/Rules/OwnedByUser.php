<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

class OwnedByUser implements ValidationRule
{
    public function __construct(
        private string $table,
        private ?string $userId = null
    ) {
        $this->userId = $userId ?? auth()->id();
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (empty($value)) {
            return;
        }

        // Validate UUID format
        if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $value)) {
            $fail("The {$attribute} must be a valid UUID.");
            return;
        }

        $exists = DB::table($this->table)
            ->where('id', $value)
            ->where('user_id', $this->userId)
            ->exists();

        if (!$exists) {
            $fail("The selected {$attribute} does not belong to you or does not exist.");
        }
    }
}
