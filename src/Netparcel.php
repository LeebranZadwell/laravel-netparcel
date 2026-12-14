<?php

namespace LeebranZadwell\Netparcel;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use LeebranZadwell\Netparcel\Packaging\Packaging;
use LeebranZadwell\Netparcel\Responses\CancelResponse;
use LeebranZadwell\Netparcel\Responses\RateResponse;
use LeebranZadwell\Netparcel\Responses\ShipmentResponse;
use Throwable;

/**
 * The netParcel JSON API (developer guide v1.9).
 *
 * Every request is a POST of one JSON object to the same URL; its top-level key picks the call:
 * `rate`, `ship`, `cancel` or `order`. Credentials go in the API_USERNAME / API_PASSWORD headers.
 * Netparcel reports problems in the JSON body, so HTTP error statuses are returned, not thrown.
 *
 * Goes through the Http, Cache and config facades (not injected instances) so Http::fake() and
 * config changes in tests apply to the shared instance.
 */
class Netparcel
{
    public const URL_PRODUCTION = 'https://api.netparcel.com/shipping_service';

    public const URL_TEST = 'https://test.netparcel.com/shipping_service';

    /**
     * Rates for every service Netparcel offers for the shipment. Pallet packaging returns LTL
     * services; see Packaging::normalize() for what's filled in for pallets.
     *
     * Successful responses are cached (config netparcel.cache); errors never are.
     *
     * @param  array<string, mixed>  $origin  Netparcel address fields (country, postal_code, province, city, name, address1...)
     * @param  array<string, mixed>  $destination
     * @param  array<string, mixed>  $packaging  packaging_information: packaging_type, uom, packages
     * @param  array<string, mixed>  $options  extra `rate` fields, such as breakdown_rates or items
     */
    public function rate(array $origin, array $destination, array $packaging, array $options = []): RateResponse
    {
        $payload = ['rate' => array_merge([
            'origin' => $origin,
            'destination' => $destination,
            'currency' => config('netparcel.currency', 'CAD'),
            'packaging_information' => $this->packaging($packaging),
        ], $options)];

        if (! config('netparcel.cache.enabled', true)) {
            return new RateResponse($this->send($payload)->json() ?? []);
        }

        /*
         * JSON keeps the field boundaries: gluing values together let different shipments share
         * a key ('1' + '23' and '12' + '3'), and so each other's cached rates.
         */
        $key = config('netparcel.cache.prefix', 'netparcel.').'rates.'.md5((string) json_encode($payload));
        $store = Cache::store(config('netparcel.cache.store'));
        $cached = $store->get($key);

        if (is_array($cached)) {
            return new RateResponse($cached);
        }

        $response = new RateResponse($this->send($payload)->json() ?? []);

        if ($response->successful()) {
            $store->put($key, $response->toArray(), $this->cacheTtl());
        }

        return $response;
    }

    /**
     * Creates a shipment (and its labels unless generate_label is false).
     *
     * @param  array<string, mixed>  $ship  the `ship` object: origin, destination, service, ship_date, pick_up,
     *                                      special_services, customs_invoice, packaging_information, references...
     */
    public function ship(array $ship): ShipmentResponse
    {
        if (isset($ship['packaging_information']) && is_array($ship['packaging_information'])) {
            $ship['packaging_information'] = $this->packaging($ship['packaging_information']);
        }

        $response = $this->send(['ship' => $ship]);

        return ShipmentResponse::fromHttp($response, 'shipment');
    }

    /**
     * An existing order: status, tracking, charges and documents (labels).
     */
    public function order(int $orderId, ?string $trackingNumber = null): ShipmentResponse
    {
        $order = array_filter([
            'order_id' => $orderId,
            'tracking_number' => $trackingNumber,
        ], fn ($value) => ! is_null($value));

        return ShipmentResponse::fromHttp($this->send(['order' => $order]), 'order');
    }

    /**
     * Cancels an order. Check successful(): when it can't be cancelled, Netparcel returns
     * errors with the order's current status.
     */
    public function cancel(int $orderId): CancelResponse
    {
        return CancelResponse::fromHttp($this->send(['cancel' => ['order_id' => $orderId]]));
    }

    /**
     * Sends a raw payload. Connection failures are retried (config netparcel.http.retries) with
     * doubled timeouts, then thrown as ConnectionException.
     *
     * @param  array<string, mixed>  $payload
     */
    public function send(array $payload): Response
    {
        return $this->client()->post((string) config('netparcel.url', self::URL_TEST), $payload);
    }

    /**
     * Fills in what Netparcel needs and we can default: uom, and freight class for pallets.
     *
     * @param  array<string, mixed>  $packaging
     * @return array<string, mixed>
     */
    public function packaging(array $packaging): array
    {
        return Packaging::normalize(
            $packaging,
            (string) config('netparcel.uom', Packaging::UOM_IMPERIAL),
            config('netparcel.pallet.freight_class'),
            (string) config('netparcel.pallet.type', 'Pallet'),
        );
    }

    protected function client(): PendingRequest
    {
        $http = (array) config('netparcel.http', []);
        $connect = (int) ($http['connect_timeout'] ?? 10);
        $timeout = (int) ($http['timeout'] ?? 30);

        return Http::asJson()
            ->acceptJson()
            ->withHeaders([
                'API_USERNAME' => (string) config('netparcel.username'),
                'API_PASSWORD' => (string) config('netparcel.password'),
            ])
            ->connectTimeout($connect)
            ->timeout($timeout)
            ->withOptions([
                'verify' => (bool) ($http['verify'] ?? true),
                'allow_redirects' => ['max' => 1],
            ])
            ->retry((int) ($http['retries'] ?? 1) + 1, 0, function (Throwable $exception, PendingRequest $request) use ($connect, $timeout): bool {
                if (! $exception instanceof ConnectionException) {
                    return false;
                }

                Log::warning('Netparcel: connection failed, retrying', ['error' => $exception->getMessage()]);

                $request->connectTimeout($connect * 2)->timeout($timeout * 2);

                return true;
            }, throw: false);
    }

    /**
     * Seconds to keep a rate response: the configured ttl, or until the end of the day.
     */
    protected function cacheTtl(): int
    {
        $ttl = config('netparcel.cache.ttl');

        if (is_numeric($ttl)) {
            return max(1, (int) $ttl);
        }

        $now = CarbonImmutable::now();

        return max(1, (int) $now->diffInSeconds($now->endOfDay()));
    }
}
