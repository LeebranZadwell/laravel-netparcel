<?php

namespace LeebranZadwell\Netparcel\Tests\Unit;

use LeebranZadwell\Netparcel\Packaging\Packaging;
use PHPUnit\Framework\TestCase;

class PackagingTest extends TestCase
{
    public function test_parcels_only_get_a_uom(): void
    {
        $packaging = Packaging::normalize(['packaging_type' => 'My Packaging', 'packages' => [['length' => 10, 'width' => 10, 'height' => 10, 'weight' => 5]]]);

        $this->assertSame('I', $packaging['uom']);
        $this->assertArrayNotHasKey('freight_class', $packaging['packages'][0]);
        $this->assertArrayNotHasKey('type', $packaging['packages'][0]);
    }

    public function test_existing_uom_is_kept(): void
    {
        $this->assertSame('M', Packaging::normalize(['packaging_type' => 'My Packaging', 'uom' => 'm', 'packages' => []])['uom']);
    }

    public function test_packaging_type_is_spelled_like_netparcel(): void
    {
        $this->assertSame('Pallet', Packaging::normalize(['packaging_type' => 'PALLET', 'packages' => []])['packaging_type']);
        $this->assertSame('My Packaging', Packaging::normalize(['packaging_type' => 'my packaging'])['packaging_type']);
        $this->assertSame('My Packaging', Packaging::normalize([])['packaging_type']);
    }

    public function test_pallets_get_a_freight_class_from_density_and_a_type(): void
    {
        $packaging = Packaging::normalize(['packaging_type' => 'Pallet', 'packages' => [
            ['length' => 48, 'width' => 40, 'height' => 54, 'weight' => 600],
            ['length' => 48, 'width' => 40, 'height' => 54, 'weight' => 600, 'freight_class' => '70', 'type' => 'Skid'],
        ]]);

        $this->assertSame('92.5', $packaging['packages'][0]['freight_class']);
        $this->assertSame('Pallet', $packaging['packages'][0]['type']);
        $this->assertSame('70', $packaging['packages'][1]['freight_class'], 'A package\'s own class wins.');
        $this->assertSame('Skid', $packaging['packages'][1]['type']);
    }

    public function test_configured_freight_class_replaces_the_density_estimate(): void
    {
        $packaging = Packaging::normalize(['packaging_type' => 'Pallet', 'packages' => [
            ['length' => 48, 'width' => 40, 'height' => 54, 'weight' => 600],
        ]], 'I', '125', 'Crate');

        $this->assertSame('125', $packaging['packages'][0]['freight_class']);
        $this->assertSame('Crate', $packaging['packages'][0]['type']);
    }

    public function test_is_pallet(): void
    {
        $this->assertTrue(Packaging::isPallet(['packaging_type' => 'pallet']));
        $this->assertFalse(Packaging::isPallet(['packaging_type' => 'My Packaging']));
    }
}
