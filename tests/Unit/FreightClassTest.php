<?php

namespace LeebranZadwell\Netparcel\Tests\Unit;

use InvalidArgumentException;
use LeebranZadwell\Netparcel\Packaging\FreightClass;
use LeebranZadwell\Netparcel\Packaging\Packaging;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FreightClassTest extends TestCase
{
    /**
     * @return array<string, array{0: float, 1: string}>
     */
    public static function densities(): array
    {
        return [
            'very dense' => [60, '50'],
            'exactly 50' => [50, '50'],
            'just under 50' => [49.99, '55'],
            '30' => [30, '60'],
            '22.5' => [22.5, '65'],
            '15' => [15, '70'],
            '12' => [12, '85'],
            '10' => [10, '92.5'],
            '8' => [8, '100'],
            '6' => [6, '125'],
            '4' => [4, '175'],
            '2' => [2, '250'],
            '1' => [1, '300'],
            'light' => [0.5, '400'],
        ];
    }

    #[DataProvider('densities')]
    public function test_class_for_density(float $density, string $class): void
    {
        $this->assertSame($class, FreightClass::forDensity($density));
    }

    public function test_density_of_a_standard_pallet(): void
    {
        // 48 x 40 x 54 in = 60 ft³; 600 lb / 60 ft³ = 10 lb/ft³.
        $this->assertEqualsWithDelta(10.0, FreightClass::density(48, 40, 54, 600), 0.0001);
        $this->assertSame('92.5', FreightClass::forPackage(48, 40, 54, 600));
    }

    public function test_metric_is_converted(): void
    {
        $imperial = FreightClass::density(48, 40, 54, 600);
        $metric = FreightClass::density(48 * 2.54, 40 * 2.54, 54 * 2.54, 600 * 0.45359237, Packaging::UOM_METRIC);

        $this->assertEqualsWithDelta($imperial, $metric, 0.0001);
    }

    public function test_missing_measurements_throw(): void
    {
        $this->expectException(InvalidArgumentException::class);

        FreightClass::forPackage(48, 40, 0, 600);
    }
}
