<?php

namespace Tests\Feature\Site;

use App\Support\FuzzyName;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NurserySearchTest extends TestCase
{
    public static function spellings(): array
    {
        return [
            'exact part'        => ['براعم', 'حضانة براعم الأمل', true],
            'without hamza'     => ['الامل', 'حضانة براعم الأمل', true],
            'ha for ta marbuta' => ['حضانه', 'حضانة براعم الأمل', true],
            'one wrong letter'  => ['براغم', 'حضانة براعم الأمل', true],
            'swapped letters'   => ['برعام', 'حضانة براعم الأمل', true],
            'still typing'      => ['برا', 'حضانة براعم الأمل', true],
            'english typo'      => ['rainbwo', 'Rainbow Kids', true],
            'another name'      => ['النجوم', 'حضانة براعم الأمل', false],
        ];
    }

    #[DataProvider('spellings')]
    public function test_names_are_matched_despite_small_mistakes(string $typed, string $name, bool $matches): void
    {
        $this->assertSame($matches, FuzzyName::score($typed, $name) !== null);
    }
}
