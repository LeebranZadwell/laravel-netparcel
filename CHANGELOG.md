# Changelog

## Unreleased

### Added
- `RateResponse::cheapest()` takes `$maxTransitDays` and `$exchangeRates`, so callers can pick
  the cheapest quick rate across currencies. With a limit, rates without `transit_days` are
  left out.
- `RateResponse::without($serviceNames)` drops services by name.
- `Rate::convertedPrice($exchangeRates)` for comparing prices in one currency.
- Laravel 13 support (`illuminate/*` ^13, Guzzle ^8, Testbench ^11).
- Laravel package for the netParcel JSON API (developer guide v1.9), extracted from
  projecttool's `NetparcelHelper`.
- `Netparcel` client and facade: `rate()`, `ship()`, `order()`, `cancel()` and `send()`.
- LTL rating with `Pallet` packaging: every pallet gets a `freight_class` (required by
  Netparcel), from the package, `netparcel.pallet.freight_class`, or its density on the NMFC
  13-tier density scale; and a handling unit `type`.
- Response objects: `RateResponse`/`Rate` (including `tariff_price` and `mode` from guide v1.8),
  `ShipmentResponse` (per-package tracking numbers, label, charges, status) and `CancelResponse`.
- Cancel requests and order lookups by tracking number, which projecttool didn't use.
- `CustomsInvoice` builder with the guide's field names.
- Config in `config/netparcel.php`; defaults to the test URL.

### Changed (compared to projecttool's NetparcelHelper)
- Rate responses with errors or without `rates` are no longer cached for the day.
- Customs invoice items use `harmonized_code` (the helper sent `harmonized`) and `weightUnit`
  `lbs` (the helper sent `I`), as the guide documents.
- `uom` is always sent; Netparcel otherwise falls back to the account setting.
