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

namespace Leapfu\CloudPrinter\Contracts;

use Leapfu\CloudPrinter\Support\PrintResult;

/**
 * 打印机接口
 *
 * 定义所有打印机驱动必须实现的方法
 */
interface PrinterInterface
{
    /**
     * 获取打印机名称
     * @return string
     */
    public function getDriverName(): string;

    /**
     * 打印文本
     * @param array $params 所需参数（推荐 sn/content/copies）
     * @return PrintResult 可用 $result['success'] 像数组读取
     */
    public function print(array $params): PrintResult;

    /**
     * 通用请求接口
     * @param string $action 接口名称
     * @param array $params 参数
     * @param string $method 请求方式
     * @return PrintResult
     */
    public function request(string $action, array $params, string $method = 'POST'): PrintResult;
}
