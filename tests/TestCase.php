<?php

namespace LeebranZadwell\Netparcel\Tests;

use LeebranZadwell\Netparcel\Facades\Netparcel;
use LeebranZadwell\Netparcel\NetparcelServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [NetparcelServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Netparcel' => Netparcel::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('cache.default', 'array');
        $app['config']->set('netparcel.url', 'https://netparcel.test/shipping_service');
        $app['config']->set('netparcel.username', 'np-user');
        $app['config']->set('netparcel.password', 'np-pass');
    }

    /**
     * @return array<string, mixed>
     */
    protected function address(string $postalCode = 'L4J7Y9'): array
    {
        return [
            'country' => 'CA',
            'postal_code' => $postalCode,
            'province' => 'ON',
            'city' => 'Vaughan',
            'name' => 'Shipping',
            'address1' => '90 Street',
            'address2' => null,
            'phone' => '4165550100',
            'fax' => null,
            'address_type' => 'business',
            'company_name' => 'Test Co',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function fixture(string $name): array
    {
        return json_decode((string) file_get_contents(__DIR__.'/Fixtures/'.$name.'.json'), true);
    }
}
