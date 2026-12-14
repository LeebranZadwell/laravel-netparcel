<?php

namespace LeebranZadwell\Netparcel;

use Illuminate\Support\ServiceProvider;

class NetparcelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/netparcel.php', 'netparcel');

        $this->app->singleton(Netparcel::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/netparcel.php' => config_path('netparcel.php'),
            ], 'netparcel-config');
        }
    }
}
