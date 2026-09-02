<?php

namespace App\Services;

final class PhoneNormalizationService
{
    public function normalize(string $phone, string $defaultCountry = 'EG'): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($phone, '+')) {
            return '+'.$digits;
        }

        return match ($defaultCountry) {
            'EG' => $this->normalizeEgyptian($digits),
            default => '+'.$digits,
        };
    }

    private function normalizeEgyptian(string $digits): string
    {
        if (str_starts_with($digits, '20')) {
            return '+'.$digits;
        }

        if (str_starts_with($digits, '0')) {
            return '+20'.substr($digits, 1);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            return '+20'.$digits;
        }

        return '+20'.$digits;
    }
}
