<?php

namespace LeebranZadwell\Netparcel\Packaging;

use InvalidArgumentException;

/**
 * NMFC freight class from density, for pallet (LTL) packages.
 *
 * Uses the 13-tier density scale the NMFC adopted on 2025-07-19 (Docket 2025-1). Density is
 * pounds per cubic foot; each tier is "at least this density". Commodities with their own NMFC
 * item may class differently, so a package's own freight_class always wins over this.
 */
class FreightClass
{
    /** @var array<int, array{0: float, 1: string}> minimum density (lb/ft³) => class, densest first */
    public const SCALE = [
        [50.0, '50'],
        [35.0, '55'],
        [30.0, '60'],
        [22.5, '65'],
        [15.0, '70'],
        [12.0, '85'],
        [10.0, '92.5'],
        [8.0, '100'],
        [6.0, '125'],
        [4.0, '175'],
        [2.0, '250'],
        [1.0, '300'],
        [0.0, '400'],
    ];

    private const CUBIC_INCHES_PER_FOOT = 1728;

    private const KG_PER_LB = 0.45359237;

    private const CM_PER_INCH = 2.54;

    public static function forDensity(float $poundsPerCubicFoot): string
    {
        foreach (self::SCALE as [$minimum, $class]) {
            if ($poundsPerCubicFoot >= $minimum) {
                return $class;
            }
        }

        return '400';
    }

    /**
     * Density in lb/ft³ from dimensions and weight in the given unit of measurement
     * ("I": inches and pounds, "M": centimetres and kilograms).
     */
    public static function density(float $length, float $width, float $height, float $weight, string $uom = Packaging::UOM_IMPERIAL): float
    {
        if ($length <= 0 || $width <= 0 || $height <= 0 || $weight <= 0) {
            throw new InvalidArgumentException('Freight class needs a positive length, width, height and weight.');
        }

        if (strtoupper($uom) === Packaging::UOM_METRIC) {
            [$length, $width, $height] = array_map(fn (float $centimetres) => $centimetres / self::CM_PER_INCH, [$length, $width, $height]);
            $weight /= self::KG_PER_LB;
        }

        return $weight / (($length * $width * $height) / self::CUBIC_INCHES_PER_FOOT);
    }

    public static function forPackage(float $length, float $width, float $height, float $weight, string $uom = Packaging::UOM_IMPERIAL): string
    {
        return self::forDensity(self::density($length, $width, $height, $weight, $uom));
    }
}
