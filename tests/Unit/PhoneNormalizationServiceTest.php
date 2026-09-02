<?php

namespace Tests\Unit;

use App\Services\PhoneNormalizationService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PhoneNormalizationServiceTest extends TestCase
{
    #[DataProvider('egyptianNumbersProvider')]
    public function test_normalizes_egyptian_numbers(string $input, string $expected): void
    {
        $service = new PhoneNormalizationService;

        $this->assertSame($expected, $service->normalize($input, 'EG'));
    }

    public static function egyptianNumbersProvider(): array
    {
        return [
            ['01012345678', '+201012345678'],
            ['1012345678', '+201012345678'],
            ['+201012345678', '+201012345678'],
            ['201012345678', '+201012345678'],
        ];
    }
}
