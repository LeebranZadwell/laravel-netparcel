<?php

namespace LeebranZadwell\Netparcel\Packaging;

/**
 * The packaging_information block shared by rate and ship requests:
 *
 *     ['packaging_type' => 'Pallet', 'uom' => 'I', 'packages' => [
 *         ['length' => 48, 'width' => 40, 'height' => 50, 'weight' => 600, 'description' => 'Machine',
 *          'freight_class' => '100', 'nmfc_code' => null, 'type' => 'Pallet', 'special_handling' => false],
 *     ]]
 */
class Packaging
{
    public const TYPE_PALLET = 'Pallet';

    public const TYPE_MY_PACKAGING = 'My Packaging';

    public const TYPE_ENVELOPE = 'Envelope';

    public const TYPE_PAK = 'Pak';

    public const TYPES = [self::TYPE_PALLET, self::TYPE_MY_PACKAGING, self::TYPE_ENVELOPE, self::TYPE_PAK];

    public const UOM_IMPERIAL = 'I';

    public const UOM_METRIC = 'M';

    /**
     * What every request needs filled in:
     *
     * - packaging_type spelled the way Netparcel lists it ("pallet" becomes "Pallet").
     * - uom, defaulted, since Netparcel otherwise uses the account setting.
     * - For pallets, a freight_class on every package (Netparcel requires one): the package's own,
     *   else $freightClass, else worked out from its density. And a handling unit `type`.
     *
     * Anything already set is left alone.
     *
     * @param  array<string, mixed>  $packaging
     * @return array<string, mixed>
     */
    public static function normalize(array $packaging, string $uom = self::UOM_IMPERIAL, ?string $freightClass = null, string $palletType = 'Pallet'): array
    {
        $packaging['packaging_type'] = self::type((string) ($packaging['packaging_type'] ?? self::TYPE_MY_PACKAGING));
        $packaging['uom'] = strtoupper((string) ($packaging['uom'] ?? $uom));

        if ($packaging['packaging_type'] !== self::TYPE_PALLET || ! is_array($packaging['packages'] ?? null)) {
            return $packaging;
        }

        $packaging['packages'] = array_map(
            fn ($package) => is_array($package) ? self::pallet($package, $packaging['uom'], $freightClass, $palletType) : $package,
            $packaging['packages'],
        );

        return $packaging;
    }

    public static function isPallet(array $packaging): bool
    {
        return self::type((string) ($packaging['packaging_type'] ?? '')) === self::TYPE_PALLET;
    }

    /**
     * The canonical spelling of a packaging type, or the value as given when it isn't one we know.
     */
    public static function type(string $type): string
    {
        foreach (self::TYPES as $known) {
            if (strcasecmp(trim($type), $known) === 0) {
                return $known;
            }
        }

        return $type;
    }

    /**
     * @param  array<string, mixed>  $package
     * @return array<string, mixed>
     */
    private static function pallet(array $package, string $uom, ?string $freightClass, string $palletType): array
    {
        if (blank($package['freight_class'] ?? null)) {
            $package['freight_class'] = filled($freightClass)
                ? (string) $freightClass
                : FreightClass::forPackage(
                    (float) ($package['length'] ?? 0),
                    (float) ($package['width'] ?? 0),
                    (float) ($package['height'] ?? 0),
                    (float) ($package['weight'] ?? 0),
                    $uom,
                );
        }

        if (blank($package['type'] ?? null)) {
            $package['type'] = $palletType;
        }

        return $package;
    }
}
