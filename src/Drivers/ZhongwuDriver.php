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
 * 中午云打印机驱动
 * 中午云打印接口文档：https://www.kancloud.cn/zhongwukeji/zhongwucloud/1154852
 *
 * 请求方式：POST / GET（按接口）
 * Content-Type：application/x-www-form-urlencoded
 * 官方推荐地址：http://apis.zhongwu.co
 */
class ZhongwuDriver extends BaseDriver
{
    /**
     * @var string API基础URL
     */
    protected string $baseUrl = 'http://apis.zhongwu.co/';

    /**
     * @var string
     */
    protected string $bodyFormat = HttpClient::BODY_FORM;

    /**
     * @var array 配置数组
     */
    protected array $config = [
        'app_id'     => '',    // 中午云应用key
        'app_secret' => '', // 中午云应用密钥
    ];

    /**
     * 获取打印机名称
     *
     * @return string
     */
    public function getDriverName(): string
    {
        return 'zhongwu';
    }

    /**
     * 获取某台打印机状态
     * @param array $params
     * @return array
     */
    public function status(array $params): PrintResult
    {
        return $this->request('status', $params, 'GET');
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

        return $this->request('', $params);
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
        return $this->request('printstatus', $params, 'GET');
    }

    /**
     * 设置音量.
     * @param array $params
     * @return array
     */
    public function sound(array $params): PrintResult
    {
        return $this->request('sound', $params);
    }

    /**
     * 设置语音（未上线）.
     * @param array $params
     * @return array
     */
    public function voice(array $params): PrintResult
    {
        return $this->request('voice', $params);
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
        $data = array_merge([
            'appid'     => $this->config['app_id'],
            'timestamp' => time(),
        ], $params);
        $data['sign'] = $this->generateSign($data);

        $url = rtrim($this->baseUrl, '/') . '/' . ltrim($action, '/');
        if ($action === '') {
            $url = rtrim($this->baseUrl, '/') . '/';
        }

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
     * 生成签名（空值不参与）
     * @param array $params
     * @return string
     */
    protected function generateSign(array $params): string
    {
        unset($params['sign']);
        ksort($params);

        $str = '';
        foreach ($params as $k => $v) {
            if (is_array($v) || $v === null || $v === '') {
                continue;
            }
            $str .= $k . (string) $v;
        }
        $str .= $this->config['app_secret'];

        return md5($str);
    }
}
