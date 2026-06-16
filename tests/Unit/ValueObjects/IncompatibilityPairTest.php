<?php

namespace Tests\Unit\ValueObjects;

use App\ValueObjects\IncompatibilityPair;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class IncompatibilityPairTest extends TestCase
{
    public function test_it_normalizes_the_pair_order(): void
    {
        $pair = new IncompatibilityPair(9, 2);

        $this->assertSame([
            'employee_id' => 2,
            'incompatible_employee_id' => 9,
        ], $pair->toArray());
    }

    public function test_it_matches_the_same_pair_regardless_of_order(): void
    {
        $pair = IncompatibilityPair::fromIds(4, 7);

        $this->assertTrue($pair->matches(7, 4));
        $this->assertTrue($pair->contains(4));
        $this->assertTrue($pair->contains(7));
        $this->assertFalse($pair->contains(10));
    }

    public function test_it_rejects_equal_employee_ids(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Um colaborador não pode ser incompatível consigo mesmo.');

        new IncompatibilityPair(5, 5);
    }

    public function test_it_rejects_non_positive_employee_ids(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Os IDs dos colaboradores devem ser maiores que zero.');

        new IncompatibilityPair(0, 3);
    }
}

