<?php

namespace LeebranZadwell\Netparcel;

/**
 * The ship request's customs_invoice block, needed for international non-document shipments.
 */
class CustomsInvoice
{
    public const BILL_TO_CONSIGNEE = 'Consignee';

    public const BILL_TO_RECEIVER = 'Receiver';

    public const REASONS = ['Sale', 'Sample', 'Repair', 'Gift', 'Return', 'Other'];

    /**
     * @param  array<int, array<string, mixed>>  $items  see item()
     * @return array<string, mixed>
     */
    public static function make(array $items, string $currency = 'CAD', string $reasonForExport = 'Sale', string $billTo = self::BILL_TO_CONSIGNEE): array
    {
        return [
            'bill_to' => $billTo,
            'invoice_currency' => strtoupper($currency),
            'reason_for_export' => $reasonForExport,
            'items' => array_values($items),
        ];
    }

    /**
     * One customs line. Weight is in pounds unless $weightUnit says otherwise.
     *
     * @return array<string, mixed>
     */
    public static function item(
        string $description,
        string $harmonizedCode,
        string $originCountry,
        int $quantity,
        float $unitPrice,
        ?float $weight = null,
        ?string $sku = null,
        string $weightUnit = 'lbs',
    ): array {
        return array_filter([
            'description' => $description,
            'harmonized_code' => $harmonizedCode,
            'origin_country_code' => strtoupper($originCountry),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'weight' => $weight,
            'weightUnit' => is_null($weight) ? null : $weightUnit,
            'sku' => $sku,
        ], fn ($value) => ! is_null($value));
    }
}
