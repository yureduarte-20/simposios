<?php

namespace Tests\Unit\Casts;

use App\Casts\BigDecimalCast;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class BigDecimalCastTest extends TestCase
{
    private BigDecimalCast $cast;

    private Model $model;

    protected function setUp(): void
    {
        parent::setUp();

        $this->cast = new BigDecimalCast;
        $this->model = new class extends Model {};
    }

    public function test_get_converts_null_and_database_values_to_big_decimal(): void
    {
        $this->assertNull($this->cast->get($this->model, 'max_score', null, []));

        $fromPadded = $this->cast->get($this->model, 'max_score', '2.50', []);
        $this->assertInstanceOf(BigDecimal::class, $fromPadded);
        $this->assertSame('2.50', $fromPadded->toString());

        $fromShort = $this->cast->get($this->model, 'max_score', '2.5', []);
        $this->assertInstanceOf(BigDecimal::class, $fromShort);
        $this->assertSame('2.50', $fromShort->toString());

        $fromInt = $this->cast->get($this->model, 'max_score', 2, []);
        $this->assertInstanceOf(BigDecimal::class, $fromInt);
        $this->assertSame('2.00', $fromInt->toString());

        $existing = BigDecimal::of('3.75');
        $resolved = $this->cast->get($this->model, 'max_score', $existing, []);
        $this->assertInstanceOf(BigDecimal::class, $resolved);
        $this->assertTrue($resolved->isEqualTo('3.75'));
    }

    public function test_get_rejects_invalid_type_or_excess_scale(): void
    {
        try {
            $this->cast->get($this->model, 'max_score', ['invalid'], []);
            $this->fail('Expected InvalidArgumentException for array.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(InvalidArgumentException::class);
        $this->cast->get($this->model, 'max_score', '2.555', []);
    }

    public function test_set_converts_big_decimal_and_valid_strings_to_scaled_decimal_string(): void
    {
        $this->assertNull($this->cast->set($this->model, 'score', null, []));
        $this->assertSame('2.50', $this->cast->set($this->model, 'score', BigDecimal::of('2.5'), []));
        $this->assertSame('2.25', $this->cast->set($this->model, 'score', '2,25', []));
        $this->assertSame('3.50', $this->cast->set($this->model, 'score', '3.5', []));
    }

    public function test_set_rejects_invalid_string_or_excess_scale(): void
    {
        try {
            $this->cast->set($this->model, 'score', '2.255', []);
            $this->fail('Expected InvalidArgumentException for 3 decimal places.');
        } catch (InvalidArgumentException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(InvalidArgumentException::class);
        $this->cast->set($this->model, 'score', BigDecimal::of('1.999'), []);
    }

    public function test_set_rejects_raw_float_or_unsupported_type(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->cast->set($this->model, 'score', 2.5, []);
    }

    public function test_supports_custom_scale_parameter(): void
    {
        $scaleThreeCast = new BigDecimalCast(3);

        $value = $scaleThreeCast->get($this->model, 'weight', '1.25', []);
        $this->assertNotNull($value);
        $this->assertSame('1.250', $value->toString());
        $this->assertSame('1.375', $scaleThreeCast->set($this->model, 'weight', '1,375', []));
    }
}
