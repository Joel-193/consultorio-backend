<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Validates an Ecuadorian national ID (cédula): 10 digits, a province code
 * between 01 and 24 (or 30 for Ecuadorians abroad), a third digit below 6
 * and a modulo 10 check digit.
 */
class CedulaEcuatoriana implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^\d{10}$/', $value)) {
            $fail('El campo :attribute debe tener 10 dígitos numéricos.');

            return;
        }

        $province = (int) substr($value, 0, 2);
        $isValidProvince = ($province >= 1 && $province <= 24) || $province === 30;

        if (! $isValidProvince || (int) $value[2] >= 6 || self::checkDigit(substr($value, 0, 9)) !== (int) $value[9]) {
            $fail('El campo :attribute no es una cédula ecuatoriana válida.');
        }
    }

    /**
     * Calculate the modulo 10 check digit for the first nine digits of a cédula.
     */
    public static function checkDigit(string $firstNineDigits): int
    {
        $sum = 0;

        foreach (str_split($firstNineDigits) as $index => $digit) {
            $product = (int) $digit * ($index % 2 === 0 ? 2 : 1);
            $sum += $product > 9 ? $product - 9 : $product;
        }

        return (10 - $sum % 10) % 10;
    }
}
