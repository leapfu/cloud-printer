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

use Leapfu\CloudPrinter\Http\HttpClient;

/**
 * 快递100云打印机驱动
 *
 * 快递100云打印接口文档：https://api.kuaidi100.com/document/dianzimiandanV2
 *
 * 请求方式：POST
 * Content-Type：application/x-www-form-urlencoded
 * 时间戳 t：毫秒级
 * 签名：MD5(param + t + key + secret) 大写
 */
class Kuaidi100Driver extends BaseDriver
{
    /**
     * @var string API基础URL
     */
    protected string $baseUrl = 'https://api.kuaidi100.com/label/order';

    /**
     * @var string
     */
    protected string $bodyFormat = HttpClient::BODY_FORM;

    /**
     * @var array 配置数组
     */
    protected array $config = [
        'key'    => '',    // 快递100应用key
        'secret' => '', // 快递100应用密钥
    ];

    /**
     * 获取打印机名称
     * @return string
     */
    public function getDriverName(): string
    {
        return 'kuaidi100';
    }

    /**
     * 电子面单下单接口
     * @param array $params 所需参数
     * @return array
     */
    public function order(array $params): PrintResult
    {
        return $this->request('order', $params);
    }

    /**
     * 电子面单取消接口
     * @param array $params 所需参数
     * @return array
     */
    public function cancel(array $params): PrintResult
    {
        return $this->request('cancel', $params);
    }

    /**
     * @deprecated 请使用 cancel()，该方法实际调用 cancel 接口
     * @param array $params 所需参数
     * @return array
     */
    public function query(array $params): PrintResult
    {
        return $this->cancel($params);
    }

    /**
     * 自定义打印 / 云打印相关能力（method=custom）
     * @param array $params 所需参数
     * @return array
     */
    public function print(array $params): PrintResult
    {
        $params = ParamNormalizer::forPrint($this->getDriverName(), $params);

        return $this->request('custom', $params);
    }

    /**
     * 发送请求
     * @param string $action 接口名称（写入 method 字段）
     * @param array $params 参数
     * @param string $method 请求方式
     * @return array
     */
    public function request(string $action, array $params, string $method = 'POST'): PrintResult
    {
        $timestamp = (string) round(microtime(true) * 1000);
        $paramJson = json_encode($params, JSON_UNESCAPED_UNICODE);

        $data = [
            'method' => $action,
            'key'    => $this->config['key'],
            't'      => $timestamp,
            'sign'   => $this->generateSign($paramJson, $timestamp),
            'param'  => $paramJson,
        ];

        $result = $this->handleRequest($this->baseUrl, $data, $method);

        if ($result instanceof PrintResult) {
            return $result;
        }

        if ($result && !empty($result['success'])) {
            return $this->formatResult(true, 'Success', $result['data'] ?? $result);
        }

        return $this->formatResult(false, $result['message'] ?? 'Unknown error', $result['data'] ?? $result);
    }

    /**
     * 生成签名：MD5(param + t + key + secret) 大写
     * @param string $paramJson
     * @param string $timestamp
     * @return string
     */
    protected function generateSign(string $paramJson, string $timestamp): string
    {
        return strtoupper(md5($paramJson . $timestamp . $this->config['key'] . $this->config['secret']));
    }
}
