# laravel-netparcel

A Laravel client for the [netParcel](https://www.netparcel.com) JSON API (developer guide v1.9):
courier and LTL (pallet) rates, shipments and labels, order lookups and cancellations.
Extracted from projecttool's `NetparcelHelper`.

## Requirements

- PHP 8.2+
- Laravel 11, 12 or 13

## Installation

The package isn't on Packagist. Add the GitHub repository to the host app's `composer.json`
(it's public, so no token is needed):

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/LeebranZadwell/laravel-netparcel" }
]
```

Then require it:

```bash
composer require leebranzadwell/laravel-netparcel:dev-main
```

The service provider and the `Netparcel` facade are auto-discovered.

## Configuration

Set these in `.env`:

```dotenv
NETPARCEL_URL=https://api.netparcel.com/shipping_service   # production (guide v1.9)
NETPARCEL_USERNAME=...
NETPARCEL_PASSWORD=...
```

Without `NETPARCEL_URL` the package uses netParcel's test environment
(`https://test.netparcel.com/shipping_service`). Other settings (currency, unit of measurement,
timeouts, rate caching, the default pallet freight class) are in `config/netparcel.php`; publish
it with:

```bash
php artisan vendor:publish --tag=netparcel-config
```

## Usage

Addresses are arrays in Netparcel's format: `country`, `postal_code`, `province`, `city`,
`name`, `address1`, `address2`, `phone`, `fax`, `address_type` (`business` or `residential`),
`company_name` (and, for ship requests, `email`).

### Rates

```php
use LeebranZadwell\Netparcel\Facades\Netparcel;
use LeebranZadwell\Netparcel\Packaging\Packaging;
use LeebranZadwell\Netparcel\Responses\Rate;

$response = Netparcel::rate($origin, $destination, [
    'packaging_type' => Packaging::TYPE_MY_PACKAGING,
    'uom'            => 'I',
    'packages'       => [
        ['length' => 20, 'width' => 12, 'height' => 10, 'weight' => 15, 'description' => 'Parts'],
    ],
]);

if (! $response->successful()) {
    // $response->errors(): list of messages from Netparcel
}

foreach ($response->rates() as $rate) {
    $rate->serviceCode();   // use this in a ship request
    $rate->serviceName();   // "UPS Standard"
    $rate->carrier();       // "UPS"
    $rate->totalPrice();    // your price
    $rate->tariffPrice();   // the carrier's list price, when sent
    $rate->mode();          // Rate::MODE_EXPRESS (1) or Rate::MODE_GROUND (2)
    $rate->transitDays();
    $rate->maxDeliveryDate();
}

$response->cheapest(Rate::MODE_GROUND);
```

Successful rate responses are cached until the end of the day; responses with errors aren't.

### LTL (pallet) rates

Use the `Pallet` packaging type. Netparcel then returns LTL services, and requires a
`freight_class` on every package. When a package has none, the package fills it in from the
package's density (see [docs/DESIGN.md](docs/DESIGN.md#freight-class)), or from
`netparcel.pallet.freight_class` if you set one. A package's own `freight_class` always wins.

```php
$response = Netparcel::rate($origin, $destination, [
    'packaging_type' => Packaging::TYPE_PALLET,
    'packages' => [
        ['length' => 48, 'width' => 40, 'height' => 54, 'weight' => 600, 'description' => 'Machine',
         'nmfc_code' => null, 'type' => 'Pallet', 'special_handling' => false],
    ],
]);
```

### Shipments and labels

```php
use LeebranZadwell\Netparcel\CustomsInvoice;

$shipment = Netparcel::ship([
    'origin'                => $origin,
    'destination'           => $destination,
    'service'               => ['service_code' => $rate->serviceCode()],
    'ship_date'             => '2026-12-15',
    'pick_up'               => [...],              // optional
    'customs_invoice'       => CustomsInvoice::make([
        CustomsInvoice::item('Equipment', '8479.89', 'CA', 1, 100.00, 12.5),
    ]),                                            // international shipments
    'packaging_information' => $packaging,
    'references'            => [['reference_name' => 'PO', 'reference_value' => '1234']],
]);

$shipment->successful();
$shipment->orderId();
$shipment->masterTrackingNumber();
$shipment->packageTrackingNumbers(); // one per package, in the order sent
$shipment->label();                  // base64 PDF
$shipment->charges();
```

### Orders and cancellations

```php
$order = Netparcel::order(453937);           // optionally a tracking number as well
$order->status();                            // READY FOR SHIPPING, IN TRANSIT, DELIVERED, CANCELLED

$cancel = Netparcel::cancel(453937);
$cancel->successful();                       // FALSE with errors() when it can't be cancelled
```

### Anything else

`Netparcel::send(['rate' => [...]])` posts a raw payload and returns the
`Illuminate\Http\Client\Response`.

## Testing

Use `Http::fake()`; the client goes through Laravel's HTTP client.

```bash
composer test
composer qa
vendor/bin/pint --test
```

Design notes, and how this differs from projecttool's old helper, are in
[docs/DESIGN.md](docs/DESIGN.md).
