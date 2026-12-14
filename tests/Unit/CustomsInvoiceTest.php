<?php

namespace LeebranZadwell\Netparcel\Tests\Unit;

use LeebranZadwell\Netparcel\CustomsInvoice;
use PHPUnit\Framework\TestCase;

class CustomsInvoiceTest extends TestCase
{
    public function test_invoice_uses_the_guides_field_names(): void
    {
        $invoice = CustomsInvoice::make([
            CustomsInvoice::item('Equipment', '8479.89', 'ca', 1, 100.0, 12.5),
        ], 'cad');

        $this->assertSame([
            'bill_to' => 'Consignee',
            'invoice_currency' => 'CAD',
            'reason_for_export' => 'Sale',
            'items' => [[
                'description' => 'Equipment',
                'harmonized_code' => '8479.89',
                'origin_country_code' => 'CA',
                'quantity' => 1,
                'unit_price' => 100.0,
                'weight' => 12.5,
                'weightUnit' => 'lbs',
            ]],
        ], $invoice);
    }

    public function test_optional_item_fields_are_left_out(): void
    {
        $item = CustomsInvoice::item('Equipment', '8479.89', 'CA', 2, 5.5);

        $this->assertArrayNotHasKey('weight', $item);
        $this->assertArrayNotHasKey('weightUnit', $item);
        $this->assertArrayNotHasKey('sku', $item);
    }
}
