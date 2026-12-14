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
     * The cheapest rate, optionally limited to one mode (Rate::MODE_*).
     */
    public function cheapest(?int $mode = null): ?Rate
    {
        $rates = array_filter($this->rates(), fn (Rate $rate) => is_null($mode) || $rate->mode() === $mode);

        usort($rates, fn (Rate $one, Rate $two) => $one->totalPrice() <=> $two->totalPrice());

        return $rates[0] ?? null;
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
