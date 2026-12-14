<?php

use LeebranZadwell\Netparcel\Netparcel;

return [
    /*
     * The netParcel JSON endpoint. This decides the environment. As of guide v1.9:
     *   production: https://api.netparcel.com/shipping_service   (Netparcel::URL_PRODUCTION)
     *   testing:    https://test.netparcel.com/shipping_service  (Netparcel::URL_TEST)
     * Defaults to testing so an unconfigured app never buys real labels.
     */
    'url' => env('NETPARCEL_URL', Netparcel::URL_TEST),

    /* API credentials issued by netParcel, sent as the API_USERNAME / API_PASSWORD headers. */
    'username' => env('NETPARCEL_USERNAME'),
    'password' => env('NETPARCEL_PASSWORD'),

    /* Currency rates are requested in. */
    'currency' => env('NETPARCEL_CURRENCY', 'CAD'),

    /*
     * Unit of measurement sent when a packaging_information block has none: "I" (pounds and
     * inches) or "M" (kilograms and centimetres). Netparcel falls back to the account's setting
     * when it's missing, so we always send one.
     */
    'uom' => env('NETPARCEL_UOM', 'I'),

    /*
     * HTTP behaviour. Netparcel reports problems in the JSON body, so error statuses are
     * returned rather than thrown. A connection failure or timeout is retried `retries` times
     * with doubled timeouts, then thrown.
     */
    'http' => [
        'connect_timeout' => 10,
        'timeout' => 30,
        'retries' => 1,
        'verify' => env('NETPARCEL_SSL_VERIFY', true),
    ],

    /*
     * Rate responses are cached so the same shipment isn't re-rated on every page view.
     * ttl: seconds, or NULL to keep them until the end of the day (rates change daily).
     * store: a cache store name, or NULL for the default store.
     * Responses with errors or without rates are never cached.
     */
    'cache' => [
        'enabled' => env('NETPARCEL_CACHE', true),
        'store' => null,
        'ttl' => null,
        'prefix' => 'netparcel.',
    ],

    /*
     * Pallet (LTL) packaging. Netparcel requires a freight_class on every package when the
     * packaging type is "Pallet". When a package has none, we work it out from its density
     * (NMFC density scale, see docs/DESIGN.md) unless freight_class is set here, which then
     * applies to every pallet without one. `type` is the handling unit sent when a package
     * has none (Pallet, Skid, Drum, Boxes...).
     */
    'pallet' => [
        'freight_class' => env('NETPARCEL_FREIGHT_CLASS'),
        'type' => 'Pallet',
    ],
];
