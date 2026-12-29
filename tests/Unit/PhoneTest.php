<?php

declare(strict_types=1);

namespace Medox\Sendit\Tests\Unit;

use Medox\Sendit\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    /** @return list<array{string, string}> */
    public static function numbers(): array
    {
        return [
            ['212600000000', '0600000000'],
            ['+212 6 00-00-00-00', '0600000000'],
            ['00212700000000', '0700000000'],
            ['+212 (0)600000000', '0600000000'],
            ['06 00 00 00 00', '0600000000'],
            ['0522000000', '0522000000'],
        ];
    }

    #[DataProvider('numbers')]
    public function test_it_writes_numbers_the_way_sendit_expects(string $given, string $expected): void
    {
        $this->assertSame($expected, Phone::local($given));
    }
}
