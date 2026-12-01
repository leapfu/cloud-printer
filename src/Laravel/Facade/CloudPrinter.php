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

namespace Leapfu\CloudPrinter\Laravel\Facade;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Leapfu\CloudPrinter\Contracts\PrinterInterface driver(string $printerType = null)
 * @method static mixed __call(string $name, array $arguments)
 *
 * @see \Leapfu\CloudPrinter\CloudPrinter
 */
class CloudPrinter extends Facade
{
    protected static function getFacadeAccessor()
    {
        return 'cloud_printer';
    }
}
