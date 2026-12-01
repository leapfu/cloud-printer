<?php
// +----------------------------------------------------------------------
// | 蓝斧LEAPFU [ 探索不止，步履不停 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2024 https://www.leapfu.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed Cloud Printer SDK is open source under the MIT license
// +----------------------------------------------------------------------
// | Author: Leapfu  <leapfu@hotmail.com>
// +----------------------------------------------------------------------

namespace Leapfu\CloudPrinter\Laravel;

use Illuminate\Support\ServiceProvider;
use Leapfu\CloudPrinter\CloudPrinter;

class CloudPrinterServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../../config/config.php',
            'cloudprint'
        );

        $this->app->singleton(CloudPrinter::class, function ($app) {
            $config = $app['config']->get('cloudprint', []);
            $printer = new CloudPrinter($config);

            if ($app->bound('log')) {
                $printer->setLogger($app->make('log'));
            }
            if ($app->bound('cache.store')) {
                $printer->setCache($app->make('cache.store'));
            }

            return $printer;
        });

        $this->app->alias(CloudPrinter::class, 'cloud_printer');
    }

    public function boot()
    {
        $this->publishes([
            __DIR__ . '/../../config/config.php' => config_path('cloudprint.php'),
        ], 'config');
    }
}
