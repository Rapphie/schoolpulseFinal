<?php

namespace Tests\Unit;

use App\Support\Quarters;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class QuartersTest extends TestCase
{
    public static function valueProvider(): array
    {
        return [
            'bare number' => ['3', 3],
            'q prefix' => ['Q2', 2],
            'ordinal label' => ['1st Quarter', 1],
            'ordinal uppercase' => ['4TH QUARTER', 4],
            'word label' => ['First Quarter', 1],
            'header word' => ['THIRD QUARTER', 3],
            'padded and mixed case' => [' 2nd quarter ', 2],
            'class record header' => ['SECOND QUARTER', 2],
            'report card header' => ['1ST QUARTER', 1],
            'bare word stem' => ['first', 1],
            'bare word stem upper' => ['SECOND', 2],
            'unrecognized word' => ['Fifth Quarter', null],
            'empty string' => ['', null],
            'null value' => [null, null],
        ];
    }

    #[DataProvider('valueProvider')]
    public function test_resolves_supported_spellings(?string $value, ?int $expected): void
    {
        $this->assertSame($expected, Quarters::tryFromValue($value));
    }

    public function test_from_value_falls_back_to_default(): void
    {
        $this->assertSame(1, Quarters::fromValue('Fifth Quarter'));
        $this->assertSame(2, Quarters::fromValue('Fifth Quarter', 2));
    }

    public function test_search_values_contain_all_spellings(): void
    {
        $this->assertSame(
            ['1', 'Q1', '1st Quarter', 'FIRST QUARTER'],
            Quarters::searchValues(1)
        );
    }

    public function test_labels_cover_exactly_four_quarters(): void
    {
        $this->assertSame([1, 2, 3, 4], array_keys(Quarters::labels()));
        $this->assertSame('3rd Quarter', Quarters::label(3));
    }

    public function test_validity_check(): void
    {
        $this->assertTrue(Quarters::isValid(2));
        $this->assertTrue(Quarters::isValid('4'));
        $this->assertFalse(Quarters::isValid(0));
        $this->assertFalse(Quarters::isValid(5));
        $this->assertFalse(Quarters::isValid('Q2'));
    }
}
