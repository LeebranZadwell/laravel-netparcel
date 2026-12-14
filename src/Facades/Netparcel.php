<?php

namespace LeebranZadwell\Netparcel\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \LeebranZadwell\Netparcel\Responses\RateResponse rate(array $origin, array $destination, array $packaging, array $options = [])
 * @method static \LeebranZadwell\Netparcel\Responses\ShipmentResponse ship(array $ship)
 * @method static \LeebranZadwell\Netparcel\Responses\ShipmentResponse order(int $orderId, ?string $trackingNumber = null)
 * @method static \LeebranZadwell\Netparcel\Responses\CancelResponse cancel(int $orderId)
 * @method static \Illuminate\Http\Client\Response send(array $payload)
 * @method static array packaging(array $packaging)
 *
 * @see \LeebranZadwell\Netparcel\Netparcel
 */
class Netparcel extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \LeebranZadwell\Netparcel\Netparcel::class;
    }
}
