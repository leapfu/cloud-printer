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

namespace Leapfu\CloudPrinter\Drivers;

use Leapfu\CloudPrinter\Support\ParamNormalizer;
use Leapfu\CloudPrinter\Support\PrintResult;

/**
 * 本地 Mock 驱动：不发真实 HTTP，便于开发联调与单测
 *
 * 配置示例：
 * 'mock' => [
 *     'fail' => false,          // true 时模拟失败
 *     'message' => 'Mocked',    // 自定义消息
 * ]
 */
class MockDriver extends BaseDriver
{
    protected array $config = [
        'fail'    => false,
        'message' => 'Mock print success',
    ];

    /** @var list<array> */
    protected array $history = [];

    public function getDriverName(): string
    {
        return 'mock';
    }

    public function print(array $params): PrintResult
    {
        $params = ParamNormalizer::forPrint($this->getDriverName(), $params);

        return $this->request('print', $params);
    }

    public function request(string $action, array $params, string $method = 'POST'): PrintResult
    {
        $record = [
            'action' => $action,
            'method' => strtoupper($method),
            'params' => $params,
            'at'     => time(),
        ];
        $this->history[] = $record;

        if (!empty($this->config['fail'])) {
            return $this->formatResult(false, (string) ($this->config['message'] ?: 'Mock print failed'), [
                'action' => $action,
            ]);
        }

        return $this->formatResult(true, (string) ($this->config['message'] ?: 'Mock print success'), [
            'action'  => $action,
            'orderId' => 'MOCK_' . date('YmdHis') . '_' . count($this->history),
            'params'  => $params,
        ]);
    }

    /**
     * 获取本次进程内的调用历史
     *
     * @return list<array>
     */
    public function history(): array
    {
        return $this->history;
    }

    public function clearHistory(): void
    {
        $this->history = [];
    }
}
