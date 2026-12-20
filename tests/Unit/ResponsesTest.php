<?php

namespace LeebranZadwell\Netparcel\Tests\Unit;

use LeebranZadwell\Netparcel\Responses\Rate;
use LeebranZadwell\Netparcel\Responses\RateResponse;
use LeebranZadwell\Netparcel\Responses\ShipmentResponse;
use LeebranZadwell\Netparcel\Tests\TestCase;

class ResponsesTest extends TestCase
{
    public function test_rates_are_read(): void
    {
        $response = new RateResponse($this->fixture('rate_response'));
        $rates = $response->rates();

        $this->assertTrue($response->successful());
        $this->assertCount(3, $rates);
        $this->assertSame('204', $rates[0]->serviceCode());
        $this->assertSame('UPS', $rates[0]->carrier());
        $this->assertSame(34.0, $rates[0]->totalPrice());
        $this->assertSame(204.49, $rates[0]->tariffPrice(), 'The guide\'s "tarriff_price" spelling is read.');
        $this->assertSame(120.0, $rates[1]->tariffPrice());
        $this->assertNull($rates[2]->tariffPrice());
        $this->assertTrue($rates[0]->isGround());
        $this->assertTrue($rates[1]->isExpress());
        $this->assertTrue($rates[2]->isGround(), 'A string mode counts.');
        $this->assertSame(3, $rates[0]->transitDays());
        $this->assertNull($rates[2]->transitDays());
        $this->assertSame('2026-12-17', $rates[0]->maxDeliveryDate()?->toDateString());
    }

    public function test_cheapest_rate_by_mode(): void
    {
        $response = new RateResponse($this->fixture('rate_response'));

        $this->assertSame('204', $response->cheapest()?->serviceCode());
        $this->assertSame('200', $response->cheapest(Rate::MODE_EXPRESS)?->serviceCode());
        $this->assertNull((new RateResponse(['rates' => []]))->cheapest());
    }

    public function test_cheapest_rate_within_transit_days(): void
    {
        $response = new RateResponse(['rates' => [
            ['service_code' => 'slow', 'total_price' => 20, 'mode' => 1, 'transit_days' => 4],
            ['service_code' => 'fast', 'total_price' => 50, 'mode' => 1, 'transit_days' => 2],
            ['service_code' => 'ground', 'total_price' => 10, 'mode' => 2, 'transit_days' => 1],
        ]]);

        $this->assertSame('fast', $response->cheapest(Rate::MODE_EXPRESS, 2)?->serviceCode());
        $this->assertSame('slow', $response->cheapest(Rate::MODE_EXPRESS)?->serviceCode());
        $this->assertNull($response->cheapest(Rate::MODE_EXPRESS, 1));

        $unknown = new RateResponse(['rates' => [['service_code' => 'unknown', 'total_price' => 5, 'mode' => 1]]]);

        $this->assertNull($unknown->cheapest(Rate::MODE_EXPRESS, 2), 'Rates without transit_days can\'t meet a limit.');
        $this->assertSame('unknown', $unknown->cheapest(Rate::MODE_EXPRESS)?->serviceCode());
    }

    public function test_cheapest_rate_compares_converted_prices(): void
    {
        $response = new RateResponse(['rates' => [
            ['service_code' => 'usd', 'total_price' => 30, 'currency' => 'USD'],
            ['service_code' => 'cad', 'total_price' => 35, 'currency' => 'CAD'],
        ]]);

        $this->assertSame('usd', $response->cheapest()?->serviceCode());
        $this->assertSame('cad', $response->cheapest(exchangeRates: ['USD' => 1.4])?->serviceCode());
        $this->assertSame(42.0, $response->rates()[0]->convertedPrice(['USD' => 1.4]));
        $this->assertSame(35.0, $response->rates()[1]->convertedPrice(['USD' => 1.4]));
    }

    public function test_without_drops_named_services(): void
    {
        $response = new RateResponse($this->fixture('rate_response'));
        $filtered = $response->without(['UPS Standard']);

        $this->assertCount(2, $filtered->rates());
        $this->assertSame('400', $filtered->cheapest()?->serviceCode());
        $this->assertCount(3, $response->rates(), 'The original response is unchanged.');
        $this->assertSame([], (new RateResponse(['errors' => ['x']]))->without(['UPS Standard'])->rates());
    }

    public function test_errors_make_a_rate_response_unsuccessful(): void
    {
        $response = new RateResponse(['errors' => [['errorMessage' => 'Invalid postal code']]]);

        $this->assertFalse($response->successful());
        $this->assertSame(['Invalid postal code'], $response->errors());
        $this->assertSame([], $response->rates());
    }

    public function test_ship_response_is_read(): void
    {
        $shipment = ShipmentResponse::fromArray($this->fixture('ship_response')['shipment']);

        $this->assertTrue($shipment->successful());
        $this->assertSame(3260135, $shipment->orderId());
        $this->assertSame('1ZMASTER', $shipment->masterTrackingNumber());
        $this->assertSame(149.01, $shipment->totalPrice());
        $this->assertSame('UPS', $shipment->carrier());
        $this->assertSame(ShipmentResponse::STATUS_READY, $shipment->status());
        $this->assertSame('JVBERi0xLjQKJeLjz9MKMi', $shipment->label());
        $this->assertSame(['1ZA', '1ZB'], $shipment->packageTrackingNumbers());
        $this->assertCount(3, $shipment->charges());
        $this->assertSame(15.37, $shipment->charges()[2]['charge_amount']);
    }

    public function test_packages_can_be_a_bare_list(): void
    {
        $shipment = ShipmentResponse::fromArray(['packaging_information' => [['tracking_number' => '1ZA'], ['tracking_number' => ' ']]]);

        $this->assertSame(['1ZA', ''], $shipment->packageTrackingNumbers());
        $this->assertSame([], ShipmentResponse::fromArray([])->packages());
        $this->assertSame([], ShipmentResponse::fromArray(['packaging_information' => ['packages' => ['a' => []]]])->packages());
    }

    public function test_order_without_a_label(): void
    {
        $order = ShipmentResponse::fromArray($this->fixture('order_response')['order']);

        $this->assertNull($order->label(), 'Order lookups can return an empty label.');
        $this->assertSame(ShipmentResponse::STATUS_IN_TRANSIT, $order->status());
        $this->assertSame([], $order->packages());
    }
}
