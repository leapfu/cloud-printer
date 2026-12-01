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
 * 优声云打印机驱动
 *
 * 优声云打印接口文档：https://www.kancloud.cn/fage/us_api/1342975
 *
 * 请求方式：POST
 * Content-Type：application/json
 */
class UshengDriver extends BaseDriver
{
    /**
     * @var string API基础URL
     */
    protected string $baseUrl = 'https://open-api.ushengyun.com/printer/';

    /**
     * @var string
     */
    protected string $bodyFormat = HttpClient::BODY_JSON;

    /**
     * @var array 配置数组
     */
    protected array $config = [
        'app_id'     => '',    // 优声云应用key
        'app_secret' => '', // 优声云应用密钥
    ];

    /**
     * 获取打印机名称
     *
     * @return string
     */
    public function getDriverName(): string
    {
        return 'usheng';
    }

    /**
     * 获取某台打印机状态
     * @param array $params
     * @return array
     */
    public function status(array $params): PrintResult
    {
        return $this->request('status', $params);
    }

    /**
     * 打印.
     * 私有参数：deviceid, devicesecret, printdata
     * 兼容：sn -> deviceid, content -> printdata
     * @param array $params
     * @return array
     */
    public function print(array $params): PrintResult
    {
        $params = ParamNormalizer::forPrint($this->getDriverName(), $params);

        return $this->request('print', $params);
    }

    /**
     * 清空待打印队列.
     * @param array $params
     * @return array
     */
    public function emptyPrintqueue(array $params): PrintResult
    {
        return $this->request('emptyprintqueue', $params);
    }

    /**
     * 取消单条未打印订单.
     * @param array $params
     * @return array
     */
    public function cancelOne(array $params): PrintResult
    {
        return $this->request('cancelone', $params);
    }

    /**
     * 查询订单是否打印成功
     * @param array $params
     * @return array
     */
    public function printStatus(array $params): PrintResult
    {
        return $this->request('printstatus', $params);
    }

    /**
     * 设置设备音量.
     * @param array $params
     * @return array
     */
    public function sound(array $params): PrintResult
    {
        return $this->request('sound', $params);
    }

    /**
     * 打印logo
     * @param array $params
     * @return array
     */
    public function logo(array $params): PrintResult
    {
        return $this->request('logo', $params);
    }

    /**
     * 发送请求
     * @param string $action 接口名称
     * @param array $params 参数
     * @param string $method 请求方式
     * @return array
     */
    public function request(string $action, array $params, string $method = 'POST'): PrintResult
    {
        $timestamp = time();
        $data = array_merge([
            'appid'     => $this->config['app_id'],
            'timestamp' => $timestamp,
        ], $params);
        $data['sign'] = $this->generateSign($data);

        $url = $this->baseUrl . $action;
        $result = $this->handleRequest($url, $data, $method);

        if ($result instanceof PrintResult) {
            return $result;
        }

        if ($result && isset($result['errNum']) && (int) $result['errNum'] === 0) {
            return $this->formatResult(true, 'Success', $result['retData'] ?? []);
        }

        return $this->formatResult(
            false,
            $result['errMsg'] ?? $result['retMsg'] ?? 'Unknown error',
            $result['retData'] ?? []
        );
    }

    /**
     * 生成签名
     *
     * @param array $params 请求参数
     * @return string
     */
    protected function generateSign(array $params): string
    {
        unset($params['sign']);
        ksort($params);

        $stringToSigned = '';
        foreach ($params as $k => $v) {
            if (is_array($v) || $v === null || $v === '') {
                continue;
            }
            $stringToSigned .= $k . (string) $v;
        }
        $stringToSigned .= $this->config['app_secret'];

        return md5($stringToSigned);
    }
}
