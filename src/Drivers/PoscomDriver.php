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
 * 佳博云打印机驱动
 * 佳博云打印接口文档：https://dev.poscom.cn/docs
 *
 * 请求方式：POST / GET（按接口）
 * Content-Type：application/x-www-form-urlencoded
 */
class PoscomDriver extends BaseDriver
{
    /**
     * @var string API基础URL
     */
    protected string $baseUrl = 'https://api.poscom.cn/';

    /**
     * @var string
     */
    protected string $bodyFormat = HttpClient::BODY_FORM;

    /**
     * @var array 配置数组
     */
    protected array $config = [
        'api_key'     => '',         // 接口密钥
        'member_code' => '',      // 商户编码
    ];

    /**
     * 获取打印机名称
     * @return string
     */
    public function getDriverName(): string
    {
        return 'poscom';
    }

    /**
     * 查询（打印机）分组列表.
     * @param array $params
     * @return array
     */
    public function group(array $params): PrintResult
    {
        return $this->request('apisc/group', $params, 'GET');
    }

    /**
     * 添加（打印机）分组.
     * @param array $params
     * @return array
     */
    public function addGroup(array $params): PrintResult
    {
        return $this->request('apisc/addgroup', $params);
    }

    /**
     * 添加打印机.
     * @param array $params
     * @return array
     */
    public function addDev(array $params): PrintResult
    {
        return $this->request('apisc/adddev', $params);
    }

    /**
     * 修改设备信息.
     * @param array $params
     * @return array
     */
    public function editDev(array $params): PrintResult
    {
        return $this->request('apisc/editdev', $params);
    }

    /**
     * 删除打印机.
     * @param array $params
     * @return array
     */
    public function delDev(array $params): PrintResult
    {
        return $this->request('apisc/deldev', $params);
    }

    /**
     * 获取某台打印机状态
     * @param array $params
     * @return array
     */
    public function getStatus(array $params): PrintResult
    {
        return $this->request('apisc/getStatus', $params);
    }

    /**
     * 模板列表.
     * @param array $params
     * @return array
     */
    public function listTemplate(array $params): PrintResult
    {
        return $this->request('apisc/listTemplate', $params);
    }

    /**
     * 指定模板打印.
     * @param array $params
     * @return array
     */
    public function templetPrint(array $params): PrintResult
    {
        return $this->request('apisc/templetPrint', $params);
    }

    /**
     * 打印.
     * 官方字段：deviceID, mode, msgDetail, times...
     * 兼容统一字段：sn -> deviceID, content -> msgDetail, copies -> times
     * @param array $params
     * @return array
     */
    public function print(array $params): PrintResult
    {
        $params = ParamNormalizer::forPrint($this->getDriverName(), $params);

        return $this->request('apisc/sendMsg', $params);
    }

    /**
     * 查询订单是否打印成功
     * @param array $params
     * @return array
     */
    public function queryState(array $params): PrintResult
    {
        return $this->request('apisc/queryState', $params, 'GET');
    }

    /**
     * 接口列表-打印机音量设置.
     * @param array $params
     * @return array
     */
    public function sendVolume(array $params): PrintResult
    {
        return $this->request('apisc/sendVolume', $params);
    }

    /**
     * 打印机切换播报类型.
     * @param array $params
     * @return array
     */
    public function setVoiceType(array $params): PrintResult
    {
        return $this->request('apisc/setVoiceType', $params);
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
        $reqTime = $this->getMillisecond();
        $data = array_merge([
            'memberCode' => $this->config['member_code'],
            'reqTime'    => $reqTime,
        ], $params);

        $data['securityCode'] = $this->buildSecurityCode($action, $data, $reqTime);

        $url = $this->baseUrl . $action;
        $result = $this->handleRequest($url, $data, $method);

        if ($result instanceof PrintResult) {
            return $result;
        }

        // sendMsg 成功码为 0；queryState 0/1 表示排队/完成，也视为成功响应
        $code = isset($result['code']) ? (int) $result['code'] : null;
        $successCodes = $action === 'apisc/queryState' ? [0, 1] : [0];

        if ($code !== null && in_array($code, $successCodes, true)) {
            return $this->formatResult(true, $result['msg'] ?? 'Success', $result);
        }

        return $this->formatResult(false, $result['msg'] ?? 'Unknown error', $result);
    }

    /**
     * 按接口组装 securityCode
     *
     * sendMsg(mode=2/3): MD5(memberCode + deviceID + msgNo? + reqTime + apiKey)
     * queryState: MD5(memberCode + reqTime + apiKey + msgNo)
     * 其他接口：MD5(memberCode + reqTime + apiKey)
     *
     * @param string $action
     * @param array $data
     * @param string $reqTime
     * @return string
     */
    protected function buildSecurityCode(string $action, array $data, string $reqTime): string
    {
        $memberCode = $this->config['member_code'];
        $apiKey = $this->config['api_key'];

        if ($action === 'apisc/sendMsg' || $action === 'apisc/templetPrint') {
            return md5(
                $memberCode
                . ($data['deviceID'] ?? '')
                . ($data['msgNo'] ?? '')
                . $reqTime
                . $apiKey
            );
        }

        if ($action === 'apisc/queryState') {
            return md5(
                $memberCode
                . $reqTime
                . $apiKey
                . ($data['msgNo'] ?? '')
            );
        }

        return md5($memberCode . $reqTime . $apiKey);
    }

    /**
     * 当前UNIX时间戳，精确到毫秒
     * @return string
     */
    public function getMillisecond(): string
    {
        return (string) round(microtime(true) * 1000);
    }
}
