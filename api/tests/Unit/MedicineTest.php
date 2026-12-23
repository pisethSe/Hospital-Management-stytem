<?php

namespace Tests\Unit;

use App\Models\Medicine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MedicineTest extends TestCase
{
    public static function stockLevels(): array
    {
        return [
            'above reorder level' => [11, 10, false],
            'at reorder level' => [10, 10, true],
            'below reorder level' => [9, 10, true],
            'empty with no reserve' => [0, 0, true],
        ];
    }

    #[DataProvider('stockLevels')]
    public function test_low_stock_is_inclusive_of_the_reorder_level(int $quantity, int $threshold, bool $expected): void
    {
        $medicine = new Medicine(['stock_qty' => $quantity, 'reorder_level' => $threshold]);

        $this->assertSame($expected, $medicine->is_low_stock);
    }
}
