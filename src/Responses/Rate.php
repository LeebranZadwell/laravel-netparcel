<?php

namespace LeebranZadwell\Netparcel\Responses;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * One service in a rate response. Prices are in dollars and cents.
 */
class Rate
{
    /** mode values in the rate response (guide v1.8+). */
    public const MODE_EXPRESS = 1;

    public const MODE_GROUND = 2;

    /**
     * @param  array<string, mixed>  $attributes  the rate as Netparcel sent it
     */
    public function __construct(public readonly array $attributes) {}

    public function serviceCode(): string
    {
        return (string) ($this->attributes['service_code'] ?? '');
    }

    public function serviceName(): string
    {
        return (string) ($this->attributes['service_name'] ?? '');
    }

    /**
     * The carrier: the first word of the service name ("UPS Standard" is UPS).
     */
    public function carrier(): string
    {
        return strtoupper(explode(' ', trim($this->serviceName()) ?: 'UNKNOWN')[0]);
    }

    public function totalPrice(): float
    {
        return (float) ($this->attributes['total_price'] ?? 0);
    }

    /**
     * The carrier's list (tariff) price, when Netparcel sends one. The guide's sample spells
     * the key "tarriff_price", so both spellings are read.
     */
    public function tariffPrice(): ?float
    {
        $price = $this->attributes['tariff_price'] ?? $this->attributes['tarriff_price'] ?? null;

        return is_numeric($price) ? (float) $price : null;
    }

    /**
     * The total price in a common currency, for comparing rates quoted in different currencies.
     * $exchangeRates maps a currency to what one unit of it is worth in the common currency,
     * such as ['USD' => 1.37] to compare in CAD. Currencies not listed count at 1.
     *
     * @param  array<string, float|int>  $exchangeRates
     */
    public function convertedPrice(array $exchangeRates = []): float
    {
        return $this->totalPrice() * (float) ($exchangeRates[$this->currency()] ?? 1);
    }

    public function currency(): string
    {
        return strtoupper((string) ($this->attributes['currency'] ?? 'CAD'));
    }

    public function mode(): ?int
    {
        $mode = $this->attributes['mode'] ?? $this->attributes['Mode'] ?? null;

        return is_numeric($mode) ? (int) $mode : null;
    }

    public function isExpress(): bool
    {
        return $this->mode() === self::MODE_EXPRESS;
    }

    public function isGround(): bool
    {
        return $this->mode() === self::MODE_GROUND;
    }

    /**
     * transit_days when Netparcel sends it (it isn't in the v1.9 guide but live responses
     * have carried it), otherwise NULL.
     */
    public function transitDays(): ?int
    {
        $days = $this->attributes['transit_days'] ?? null;

        return is_numeric($days) ? (int) $days : null;
    }

    public function minDeliveryDate(): ?CarbonImmutable
    {
        return $this->date('min_delivery_date');
    }

    public function maxDeliveryDate(): ?CarbonImmutable
    {
        return $this->date('max_delivery_date');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->attributes;
    }

    private function date(string $key): ?CarbonImmutable
    {
        $value = $this->attributes[$key] ?? null;

        if (blank($value)) {
            return null;
        }

        try {
            return CarbonImmutable::parse((string) $value);
        } catch (Throwable) {
            return null;
        }
    }
}
