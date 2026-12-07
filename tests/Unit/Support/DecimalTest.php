<?php

namespace Tests\Unit\Support;

use App\Support\Decimal;
use Brick\Math\BigDecimal;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DecimalTest extends TestCase
{
    public function test_big_decimal_avoids_floating_point_precision_errors(): void
    {
        $result = Decimal::parse('0.1')->plus(Decimal::parse('0.2'));

        $this->assertInstanceOf(BigDecimal::class, $result);
        $this->assertTrue($result->isEqualTo('0.30'));
        $this->assertSame('0.30', $result->toString());
        $this->assertSame('0,30', Decimal::format($result));
    }

    public function test_sum_of_criteria_matches_global_max_score_exactly(): void
    {
        $total = Decimal::sum(['2.00', '3.00', '3.00', '2.00']);

        $this->assertTrue($total->isEqualTo(Decimal::maxScore()));
        $this->assertTrue($total->isEqualTo(BigDecimal::ten()));
        $this->assertSame('10.00', $total->toString());
        $this->assertSame('10,00', Decimal::format($total));
    }

    #[DataProvider('validStringProvider')]
    public function test_parses_valid_strings_into_scaled_big_decimal(
        string $input,
        string $expectedDecimal,
        string $expectedPtBr,
    ): void {
        $this->assertTrue(Decimal::isValid($input));

        $decimal = Decimal::parse($input);

        $this->assertInstanceOf(BigDecimal::class, $decimal);
        $this->assertSame(2, $decimal->getScale());
        $this->assertSame($expectedDecimal, $decimal->toString());
        $this->assertSame($expectedPtBr, Decimal::format($decimal));
    }

    public static function validStringProvider(): array
    {
        return [
            'integer' => ['2', '2.00', '2,00'],
            'one decimal dot' => ['2.5', '2.50', '2,50'],
            'two decimals dot' => ['2.25', '2.25', '2,25'],
            'two decimals comma' => ['2,25', '2.25', '2,25'],
            'trimmed with comma' => ['  2,50  ', '2.50', '2,50'],
            'zero integer' => ['0', '0.00', '0,00'],
            'zero decimal' => ['0.00', '0.00', '0,00'],
            'leading zeros' => ['007.5', '7.50', '7,50'],
            'ten' => ['10,00', '10.00', '10,00'],
        ];
    }

    #[DataProvider('invalidStringProvider')]
    public function test_rejects_invalid_strings(string $input): void
    {
        $this->assertFalse(Decimal::isValid($input));

        $this->expectException(InvalidArgumentException::class);
        Decimal::parse($input);
    }

    public static function invalidStringProvider(): array
    {
        return [
            'three decimals' => ['2.255'],
            'three decimals comma' => ['2,255'],
            'negative integer' => ['-1'],
            'negative decimal' => ['-0.5'],
            'plus sign' => ['+2.00'],
            'scientific notation' => ['1e2'],
            'text' => ['abc'],
            'empty' => [''],
            'whitespace' => ['   '],
            'leading dot' => ['.5'],
            'trailing dot' => ['2.'],
            'trailing comma' => ['2,'],
        ];
    }

    public function test_zero_and_empty_sum_return_scaled_zero(): void
    {
        $zero = Decimal::zero();
        $emptySum = Decimal::sum([]);

        $this->assertSame('0.00', $zero->toString());
        $this->assertTrue($emptySum->isEqualTo($zero));
        $this->assertSame('0,00', Decimal::format($emptySum));
    }

    public function test_average_returns_null_for_empty_iterable_and_rounds_half_up(): void
    {
        $this->assertNull(Decimal::average([]));

        $roundedUp = Decimal::average(['7.00', '8.00', '8.00']);
        $this->assertNotNull($roundedUp);
        $this->assertTrue($roundedUp->isEqualTo('7.67'));
        $this->assertSame('7,67', Decimal::format($roundedUp));

        $exactHalf = Decimal::average([BigDecimal::of('1.00'), BigDecimal::of('1.01')]);
        $this->assertNotNull($exactHalf);
        $this->assertTrue($exactHalf->isEqualTo('1.01'));

        $roundedDown = Decimal::average(['7.00', '7.00', '8.00']);
        $this->assertNotNull($roundedDown);
        $this->assertTrue($roundedDown->isEqualTo('7.33'));
    }

    public function test_sum_accepts_big_decimal_instances_and_rejects_invalid_items(): void
    {
        $sum = Decimal::sum([
            BigDecimal::of('1.5'),
            '2,50',
            BigDecimal::of('1.00'),
        ]);

        $this->assertTrue($sum->isEqualTo('5.00'));

        $this->expectException(InvalidArgumentException::class);
        Decimal::sum([1.5]);
    }

    public function test_sum_rejects_negative_or_over_scaled_big_decimal(): void
    {
        try {
            Decimal::sum([BigDecimal::of('-1.00')]);
            $this->fail('Expected exception for negative BigDecimal.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(InvalidArgumentException::class);
        Decimal::sum([BigDecimal::of('2.255')]);
    }
}
