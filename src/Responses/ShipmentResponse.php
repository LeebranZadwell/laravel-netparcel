<?php

namespace LeebranZadwell\Netparcel\Responses;

use Illuminate\Http\Client\Response;
use LeebranZadwell\Netparcel\Concerns\HasErrors;

/**
 * A shipment, from a ship response (`shipment`) or an order information response (`order`).
 * Both have the same fields; ship responses add per-package information.
 */
class ShipmentResponse
{
    use HasErrors;

    public const STATUS_READY = 'READY FOR SHIPPING';

    public const STATUS_IN_TRANSIT = 'IN TRANSIT';

    public const STATUS_DELIVERED = 'DELIVERED';

    public const STATUS_CANCELLED = 'CANCELLED';

    /**
     * @param  array<string, mixed>  $shipment  the `shipment` or `order` object
     * @param  list<string>  $errors
     */
    public function __construct(
        protected array $shipment,
        protected array $errors = [],
        protected ?Response $response = null,
    ) {}

    /**
     * @param  string  $key  `shipment` for ship responses, `order` for order information
     */
    public static function fromHttp(Response $response, string $key): self
    {
        $body = is_array($response->json()) ? $response->json() : [];

        return new self(is_array($body[$key] ?? null) ? $body[$key] : [], static::errorsIn($body), $response);
    }

    /**
     * @param  array<string, mixed>  $shipment
     */
    public static function fromArray(array $shipment): self
    {
        return new self($shipment);
    }

    /**
     * Netparcel returned a shipment with an order id and no errors.
     */
    public function successful(): bool
    {
        return $this->errors === [] && ! is_null($this->orderId());
    }

    public function isEmpty(): bool
    {
        return $this->shipment === [];
    }

    public function orderId(): ?int
    {
        $id = $this->shipment['order_id'] ?? null;

        return is_numeric($id) ? (int) $id : null;
    }

    public function masterTrackingNumber(): ?string
    {
        $number = $this->shipment['master_tracking_num'] ?? null;

        return blank($number) ? null : (string) $number;
    }

    public function trackingUrl(): ?string
    {
        $url = $this->shipment['tracking_url'] ?? null;

        return blank($url) ? null : (string) $url;
    }

    public function totalPrice(): float
    {
        return (float) ($this->shipment['total_price'] ?? 0);
    }

    public function currency(): string
    {
        return strtoupper((string) ($this->shipment['currency'] ?? 'CAD'));
    }

    public function serviceName(): ?string
    {
        $name = $this->shipment['service_name'] ?? null;

        return blank($name) ? null : (string) $name;
    }

    public function serviceCode(): ?string
    {
        $code = $this->shipment['service_code'] ?? null;

        return blank($code) ? null : (string) $code;
    }

    /**
     * The carrier: the first word of the service name ("UPS Standard" is UPS).
     */
    public function carrier(): string
    {
        return strtoupper(explode(' ', trim((string) $this->serviceName()) ?: 'UNKNOWN')[0]);
    }

    /**
     * READY FOR SHIPPING, IN TRANSIT, DELIVERED or CANCELLED. The guide's sample uses
     * "Ready For Shipping", so it's upper-cased here.
     */
    public function status(): ?string
    {
        $status = $this->shipment['status'] ?? null;

        if (is_array($status)) {
            $status = $status['status_name'] ?? null;
        }

        return blank($status) ? null : strtoupper((string) $status);
    }

    /**
     * @return list<array{charge_name: string|null, charge_code: string|null, charge_amount: float}>
     */
    public function charges(): array
    {
        return array_values(array_map(fn (array $charge) => [
            'charge_name' => $charge['charge_name'] ?? null,
            'charge_code' => $charge['charge_code'] ?? null,
            'charge_amount' => (float) ($charge['charge_amount'] ?? 0),
        ], array_filter((array) ($this->shipment['charges'] ?? []), 'is_array')));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function documents(): array
    {
        return array_values(array_filter((array) ($this->shipment['documents'] ?? []), 'is_array'));
    }

    /**
     * The labels document as base64 (a PDF): the one named "labels", else the first document.
     * NULL when there's none or it's empty (order lookups can return an empty string).
     */
    public function label(): ?string
    {
        $documents = $this->documents();
        $labels = array_values(array_filter($documents, fn (array $document) => strcasecmp((string) ($document['document_name'] ?? ''), 'labels') === 0));
        $label = ($labels[0] ?? $documents[0] ?? [])['base64_encoded_string'] ?? null;

        return blank($label) ? null : (string) $label;
    }

    /**
     * The packages in the response: packaging_information.packages, or packaging_information
     * itself when it's already a list. Empty when the response has no per-package information.
     *
     * @return list<array<string, mixed>>
     */
    public function packages(): array
    {
        $packaging = $this->shipment['packaging_information'] ?? null;

        if (! is_array($packaging)) {
            return [];
        }

        $packages = array_key_exists('packages', $packaging) ? $packaging['packages'] : $packaging;

        if (! is_array($packages) || ! array_is_list($packages)) {
            return [];
        }

        return array_map(fn ($package) => is_array($package) ? $package : [], $packages);
    }

    /**
     * Each package's tracking number, in the order the packages were sent ('' when a package
     * has none).
     *
     * @return list<string>
     */
    public function packageTrackingNumbers(): array
    {
        return array_map(fn (array $package) => trim((string) ($package['tracking_number'] ?? '')), $this->packages());
    }

    /**
     * @return list<string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    public function httpResponse(): ?Response
    {
        return $this->response;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->shipment;
    }
}
