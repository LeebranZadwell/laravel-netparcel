# Design notes

Why the package looks the way it does. Newest decisions are under [Decisions](#decisions).

## What this is

A thin client for the netParcel JSON API, guide v1.9 (`netParcel JSON API Developer Guide v1.9`,
April 2025). It was projecttool's `App\Helpers\NetparcelHelper`; the parts that only talk to
Netparcel moved here, and the parts that know about projecttool's models stayed there.

| Was in `NetparcelHelper` | Now |
| --- | --- |
| `_netparcel__request()` (POST, credentials, retry) | `Netparcel::send()` |
| `_rates__get()` (rate request, cached for the day) | `Netparcel::rate()` → `RateResponse` |
| `_labels__get()` | `Netparcel::ship()` → `ShipmentResponse` |
| `order__get()` / `info__get()` | `Netparcel::order()` → `ShipmentResponse` (caching stays in the app) |
| `commercialinvoice__get()` (placeholder lot) | `CustomsInvoice::make()` / `item()`; the placeholder contents stay in the app |
| Reading per-package tracking from a ship response | `ShipmentResponse::packages()` / `packageTrackingNumbers()` |
| `shipment__handle()` (saves a `NetparcelRecord`, updates the `Shipment`) | Stays in projecttool: it's about the app's models |
| `$rules__rate` (form validation) | Stays in projecttool: it's about the app's forms |
| — | `Netparcel::cancel()`, LTL freight class, `Rate` accessors (new) |

projecttool keeps `NetparcelHelper` as a thin wrapper with the same method names and return
shapes, so callers (and branches in flight) didn't have to change.

## The API, as the guide describes it

- One URL; the JSON object's top-level key picks the call: `rate`, `ship`, `cancel`, `order`.
- Credentials in `API_USERNAME` / `API_PASSWORD` headers.
- v1.9 moved production to `https://api.netparcel.com/shipping_service`. Testing is
  `https://test.netparcel.com/shipping_service`. **Check the host app's `NETPARCEL_URL`**: if it
  still points at an older production host, it needs updating.
- Errors come back in the body (`errors: [{errorMessage}]`; cancel uses `errorMessages`), often
  with a 200. So HTTP errors aren't thrown; every response object has `errors()` and
  `successful()`.

### What changed since projecttool's implementation (guide 1.5 → 1.9)

| Version | Change | What the package does |
| --- | --- | --- |
| 1.5 | `uom` under `packaging_information` (`I` or `M`), else the account default | Always sends one (config `netparcel.uom`, default `I`) |
| 1.6 | `generate_label` on ship requests (default true) | Passed through as given |
| 1.7 | `special_handling` per package on rate and ship requests | Passed through as given |
| 1.7 | Ship response gained per-package details (with `tracking_number`) | `ShipmentResponse::packageTrackingNumbers()` |
| 1.8 | `tariff_price` and `mode` (1 Express, 2 Ground) in rate responses | `Rate::tariffPrice()`, `mode()`, `isExpress()`, `isGround()` |
| 1.9 | Production URL is `api.netparcel.com` | `Netparcel::URL_PRODUCTION`; set `NETPARCEL_URL` |

Also in the guide and now supported: cancel requests, order lookups by `tracking_number`, and
pallet packages' `freight_class`, `nmfc_code` and `type`.

Things the guide is loose about, handled defensively:

- The sample rate response spells it `tarriff_price`; the field table says `tariff_price`. Both
  are read.
- The field table capitalises `Mode`; samples elsewhere use `mode`. Both are read, and string
  values (`"2"`) count.
- `transit_days` isn't in the guide, but live responses have carried it (projecttool reads it).
  `Rate::transitDays()` returns it when present and NULL otherwise; `min/max_delivery_date` are
  there too.
- Ship status samples say "Ready For Shipping"; the order status table says
  "READY FOR SHIPPING". Statuses are upper-cased.
- Order lookups can return an empty `base64_encoded_string`; `label()` returns NULL for it.

## LTL (pallet) rating

Netparcel returns LTL services when `packaging_type` is `Pallet`. The guide makes
`freight_class` **required on every package** when the type is Pallet. projecttool's freight
estimates (PR 9, `FREIGHT_NETPARCEL_LTL`) already send `packaging_type: Pallet` but no freight
class, which Netparcel would reject; the package fills it in, so that code works unchanged.

`Packaging::normalize()` runs on every rate and ship request:

1. `packaging_type` is spelled the way Netparcel lists it (`pallet` → `Pallet`).
2. `uom` defaults from config.
3. For pallets only, each package without a `freight_class` gets one, and each package without a
   `type` gets `netparcel.pallet.type` (`Pallet`).

Anything already set is left alone.

### Freight class

Order of preference for each pallet:

1. The package's own `freight_class` (the commodity's NMFC class, if known).
2. `netparcel.pallet.freight_class` (`NETPARCEL_FREIGHT_CLASS`), when the business ships one kind
   of freight.
3. Its density on the NMFC 13-tier density scale (effective 2025-07-19, NMFC Docket 2025-1):

| lb/ft³ (at least) | Class |
| --- | --- |
| 50 | 50 |
| 35 | 55 |
| 30 | 60 |
| 22.5 | 65 |
| 15 | 70 |
| 12 | 85 |
| 10 | 92.5 |
| 8 | 100 |
| 6 | 125 |
| 4 | 175 |
| 2 | 250 |
| 1 | 300 |
| below 1 | 400 |

Density uses the package's outer dimensions and weight (so include the pallet itself), with
metric converted first. It's an estimate: some commodities have their own class, and carriers
can re-class on inspection, so treat LTL rates from a density class as quotes, not final costs.

## Caching

Rate responses are cached because the same shipment is re-rated on page views and estimates
rate several legs. Key: `netparcel.rates.` + md5 of the whole JSON payload, which keeps field
boundaries (gluing values together once let `'1' + '23'` and `'12' + '3'` share a key) and
includes the normalised packaging, so an LTL and a parcel request never share a key.

Only successful responses (a `rates` list and no errors) are cached. The helper cached whatever
came back, so one Netparcel hiccup hid rates for the rest of the day.

TTL is until the end of the day (rates change daily) unless `netparcel.cache.ttl` is set.

## HTTP

The package uses Laravel's HTTP client through the `Http` facade (so `Http::fake()` works in host
app tests) with its own settings instead of projecttool's `Http::external()` macro: 10s connect /
30s total, one retry on connection failures with doubled timeouts, then a
`ConnectionException`. Error statuses are returned, not thrown.

## Decisions

### 2026-12-20: Rate picking lives in the package, pricing stays in the app

projecttool's estimates picked the cheapest ground and quick express rates by hand, comparing
USD and CAD prices with the estimate's exchange rate. That selection is generic, so
`RateResponse::cheapest()` now takes a transit day limit and exchange rates, and `without()`
drops unwanted services. Markups, brokerage, storage and the exchange rate itself stay in the
app. A rate without `transit_days` fails a transit day limit: nothing says it arrives in time,
so it can't back a two-day price. The guide doesn't document the field, so a limit may leave
no rate at all.

### 2026-12-14: Thin package, app logic stays in the app

`shipment__handle()` and the form rules depend on projecttool's `Shipment`, `NetparcelRecord`
and forms, so they stayed. The package returns response objects that make that code shorter
(tracking numbers, label, carrier). projecttool's `NetparcelHelper` keeps its public methods and
return shapes, so other branches (freight estimates) merge without changes.

### 2026-12-14: Fill in freight class rather than require it

Making callers send a freight class would have broken the freight estimate LTL path and the
shipment screens, which don't record one. Density is the NMFC default for most freight and needs
only what we already have. A per-package class or a configured class overrides it.

### 2026-12-14: Customs invoice field names follow the guide

The helper sent `harmonized` and `weightUnit: "I"`; the guide (and its sample) use
`harmonized_code` and `weightUnit: "lbs"`. The package uses the guide's names. If international
labels start failing on customs fields, compare against a live response first.

### 2026-12-14: Default to the test URL

Without `NETPARCEL_URL`, requests go to Netparcel's test environment, so a misconfigured app
can't buy real labels. Production apps must set `NETPARCEL_URL`.

### 2026-12-14: Public repo, installed as a VCS repository

The repo is public for now, so host apps add it as a `vcs` repository with the HTTPS URL and need
no Composer auth token. It isn't on Packagist; until it's tagged, require `dev-main`.
