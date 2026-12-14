<?php

namespace LeebranZadwell\Netparcel\Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use LeebranZadwell\Netparcel\Facades\Netparcel;
use LeebranZadwell\Netparcel\Netparcel as Client;
use LeebranZadwell\Netparcel\Tests\TestCase;

class NetparcelClientTest extends TestCase
{
    /**
     * @var array<string, mixed>
     */
    private array $parcels = ['packaging_type' => 'My Packaging', 'packages' => [['length' => 10, 'width' => 8, 'height' => 6, 'weight' => 5]]];

    public function test_defaults_to_the_test_environment(): void
    {
        $config = require __DIR__.'/../../config/netparcel.php';

        $this->assertSame(Client::URL_TEST, $config['url']);
        $this->assertSame('https://api.netparcel.com/shipping_service', Client::URL_PRODUCTION);
    }

    public function test_rate_posts_credentials_currency_and_packaging(): void
    {
        Http::fake(['netparcel.test/*' => Http::response($this->fixture('rate_response'))]);

        $response = Netparcel::rate($this->address('M5V2T6'), $this->address(), $this->parcels);

        $this->assertCount(3, $response->rates());

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://netparcel.test/shipping_service'
                && $request->method() === 'POST'
                && $request->hasHeader('API_USERNAME', 'np-user')
                && $request->hasHeader('API_PASSWORD', 'np-pass')
                && $request['rate']['currency'] === 'CAD'
                && $request['rate']['origin']['postal_code'] === 'M5V2T6'
                && $request['rate']['packaging_information']['uom'] === 'I'
                && $request['rate']['packaging_information']['packaging_type'] === 'My Packaging';
        });
    }

    public function test_ltl_rate_sends_pallets_with_freight_class(): void
    {
        Http::fake(['netparcel.test/*' => Http::response(['rates' => []])]);

        Netparcel::rate($this->address('M5V2T6'), $this->address(), ['packaging_type' => 'pallet', 'packages' => [
            ['length' => 48, 'width' => 40, 'height' => 54, 'weight' => 600, 'description' => 'Machine'],
        ]], ['breakdown_rates' => true]);

        Http::assertSent(function (Request $request) {
            $packaging = $request['rate']['packaging_information'];

            return $packaging['packaging_type'] === 'Pallet'
                && $packaging['packages'][0]['freight_class'] === '92.5'
                && $packaging['packages'][0]['type'] === 'Pallet'
                && $request['rate']['breakdown_rates'] === true;
        });
    }

    public function test_rates_are_cached_per_shipment(): void
    {
        Http::fake(['netparcel.test/*' => Http::response($this->fixture('rate_response'))]);

        Netparcel::rate($this->address('M5V2T6'), $this->address(), $this->parcels);
        Netparcel::rate($this->address('M5V2T6'), $this->address(), $this->parcels);
        Http::assertSentCount(1);

        Netparcel::rate($this->address('M5V2T7'), $this->address(), $this->parcels);
        Http::assertSentCount(2);
    }

    public function test_cache_keys_keep_field_boundaries(): void
    {
        Http::fake(['netparcel.test/*' => Http::response(['rates' => []])]);

        Netparcel::rate(['address1' => '1', 'address2' => '23'], $this->address(), $this->parcels);
        Netparcel::rate(['address1' => '12', 'address2' => '3'], $this->address(), $this->parcels);

        Http::assertSentCount(2);
    }

    public function test_errors_are_not_cached(): void
    {
        Http::fake(['netparcel.test/*' => Http::sequence()
            ->push(['errors' => [['errorMessage' => 'Service unavailable']]])
            ->push($this->fixture('rate_response'))]);

        $first = Netparcel::rate($this->address('M5V2T6'), $this->address(), $this->parcels);
        $second = Netparcel::rate($this->address('M5V2T6'), $this->address(), $this->parcels);

        $this->assertSame(['Service unavailable'], $first->errors());
        $this->assertCount(3, $second->rates());
    }

    public function test_caching_can_be_turned_off(): void
    {
        config(['netparcel.cache.enabled' => false]);
        Http::fake(['netparcel.test/*' => Http::response($this->fixture('rate_response'))]);

        Netparcel::rate($this->address('M5V2T6'), $this->address(), $this->parcels);
        Netparcel::rate($this->address('M5V2T6'), $this->address(), $this->parcels);

        Http::assertSentCount(2);
    }

    public function test_ship_returns_the_shipment(): void
    {
        Http::fake(['netparcel.test/*' => Http::response($this->fixture('ship_response'))]);

        $shipment = Netparcel::ship([
            'origin' => $this->address('M5V2T6'),
            'destination' => $this->address(),
            'service' => ['service_code' => '204'],
            'ship_date' => '2026-12-15',
            'packaging_information' => ['packaging_type' => 'Pallet', 'packages' => [['length' => 48, 'width' => 40, 'height' => 54, 'weight' => 600]]],
        ]);

        $this->assertTrue($shipment->successful());
        $this->assertSame(3260135, $shipment->orderId());
        $this->assertSame(200, $shipment->httpResponse()?->status());

        Http::assertSent(fn (Request $request) => $request['ship']['service']['service_code'] === '204'
            && $request['ship']['packaging_information']['packages'][0]['freight_class'] === '92.5');
    }

    public function test_ship_errors_are_reported(): void
    {
        Http::fake(['netparcel.test/*' => Http::response(['errors' => [['errorMessage' => 'Invalid service code']]], 400)]);

        $shipment = Netparcel::ship(['service' => ['service_code' => 'x']]);

        $this->assertFalse($shipment->successful());
        $this->assertTrue($shipment->isEmpty());
        $this->assertSame(['Invalid service code'], $shipment->errors());
    }

    public function test_order_lookup_sends_the_tracking_number_when_given(): void
    {
        Http::fake(['netparcel.test/*' => Http::response($this->fixture('order_response'))]);

        $this->assertSame(453937, Netparcel::order(453937)->orderId());
        Netparcel::order(453937, '1Z300V1X6832744762');

        Http::assertSent(fn (Request $request) => $request->data() === ['order' => ['order_id' => 453937]]);
        Http::assertSent(fn (Request $request) => $request->data() === ['order' => ['order_id' => 453937, 'tracking_number' => '1Z300V1X6832744762']]);
    }

    public function test_cancel(): void
    {
        Http::fake(['netparcel.test/*' => Http::sequence()
            ->push(['shipment' => ['status' => 'CANCELLED', 'order_id' => 366157]])
            ->push(['shipment' => ['status' => 'IN TRANSIT', 'order_id' => 366157], 'errorMessages' => ['Already picked up']])]);

        $cancelled = Netparcel::cancel(366157);
        $refused = Netparcel::cancel(366157);

        $this->assertTrue($cancelled->successful());
        $this->assertSame(366157, $cancelled->orderId());
        $this->assertFalse($refused->successful());
        $this->assertSame('IN TRANSIT', $refused->status());
        $this->assertSame(['Already picked up'], $refused->errors());

        Http::assertSent(fn (Request $request) => $request->data() === ['cancel' => ['order_id' => 366157]]);
    }

    public function test_connection_failure_is_retried_once(): void
    {
        $attempts = 0;

        Http::fake(function () use (&$attempts) {
            if (++$attempts === 1) {
                throw new ConnectionException('cURL error 28: Operation timed out');
            }

            return Http::response(['rates' => []]);
        });

        Netparcel::send(['rate' => []]);

        $this->assertSame(2, $attempts);
    }

    public function test_repeated_connection_failure_throws(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out'));

        $this->expectException(ConnectionException::class);

        Netparcel::send(['rate' => []]);
    }
}
