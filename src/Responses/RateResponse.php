<?php

namespace LeebranZadwell\Netparcel\Responses;

use LeebranZadwell\Netparcel\Concerns\HasErrors;

class RateResponse
{
    use HasErrors;

    /**
     * @param  array<string, mixed>  $body  the decoded response body
     */
    public function __construct(protected array $body) {}

    /**
     * Netparcel answered with a list of rates (possibly empty) and no errors.
     */
    public function successful(): bool
    {
        return is_array($this->body['rates'] ?? null) && $this->errors() === [];
    }

    /**
     * @return list<Rate>
     */
    public function rates(): array
    {
        return array_values(array_map(
            fn (array $rate) => new Rate($rate),
            array_filter((array) ($this->body['rates'] ?? []), 'is_array'),
        ));
    }

    /**
     * The cheapest rate, optionally limited to one mode (Rate::MODE_*) and to rates that arrive
     * within $maxTransitDays. With a limit, rates without transit_days are left out, since
     * nothing says they arrive in time. Prices are compared after $exchangeRates (see
     * Rate::convertedPrice()).
     *
     * @param  array<string, float|int>  $exchangeRates
     */
    public function cheapest(?int $mode = null, ?int $maxTransitDays = null, array $exchangeRates = []): ?Rate
    {
        $rates = array_filter($this->rates(), fn (Rate $rate) => (is_null($mode) || $rate->mode() === $mode)
            && (is_null($maxTransitDays) || ($rate->transitDays() ?? PHP_INT_MAX) <= $maxTransitDays));

        usort($rates, fn (Rate $one, Rate $two) => $one->convertedPrice($exchangeRates) <=> $two->convertedPrice($exchangeRates));

        return $rates[0] ?? null;
    }

    /**
     * A copy of the response without the named services, matched on service_name.
     *
     * @param  list<string>  $serviceNames
     */
    public function without(array $serviceNames): self
    {
        $body = $this->body;

        if (is_array($body['rates'] ?? null)) {
            $body['rates'] = array_values(array_filter(
                $body['rates'],
                fn ($rate) => ! is_array($rate) || ! in_array((string) ($rate['service_name'] ?? ''), $serviceNames, true),
            ));
        }

        return new self($body);
    }

    /**
     * @return list<string>
     */
    public function errors(): array
    {
        return static::errorsIn($this->body);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->body;
    }
}
