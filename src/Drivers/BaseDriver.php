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

use Leapfu\CloudPrinter\Contracts\PrinterInterface;
use Leapfu\CloudPrinter\Exceptions\NetworkException;
use Leapfu\CloudPrinter\Http\HttpClient;
use Leapfu\CloudPrinter\Support\PrintResult;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * 打印机基类
 * 提供所有打印机驱动共用的功能
 */
abstract class BaseDriver implements PrinterInterface
{
    /**
     * @var array 配置数组
     */
    protected array $config = [];

    /**
     * @var HttpClient HTTP客户端
     */
    protected HttpClient $httpClient;

    /**
     * @var LoggerInterface 日志实例
     */
    protected LoggerInterface $logger;

    /**
     * @var CacheInterface 缓存实例
     */
    protected CacheInterface $cache;

    /**
     * 请求体格式：json|form|multipart
     * 各驱动按厂商文档覆盖
     *
     * @var string
     */
    protected string $bodyFormat = HttpClient::BODY_JSON;

    /**
     * 获取驱动名称
     * @return string
     */
    abstract public function getDriverName(): string;

    /**
     * 构造函数
     * @param array $config 打印机配置
     * @param HttpClient $http 客户端实例
     * @param LoggerInterface $logger 日志实例
     * @param CacheInterface $cache 缓存实例
     */
    public function __construct(array $config, HttpClient $http, LoggerInterface $logger, CacheInterface $cache)
    {
        $this->config = array_merge($this->config, $config);
        $this->httpClient = $http;
        $this->logger = $logger;
        $this->cache = $cache;
    }

    /**
     * 处理请求
     *
     * 成功时返回厂商原始数组；网络失败时返回 PrintResult。
     *
     * @param string $url 请求URL
     * @param array $data 请求数据
     * @param string $method 请求方式
     * @param string|null $bodyFormat 覆盖默认请求体格式
     * @return array|PrintResult
     */
    protected function handleRequest(
        string $url,
        array $data,
        string $method = 'POST',
        ?string $bodyFormat = null
    ): array|PrintResult {
        $format = $bodyFormat ?? $this->bodyFormat;

        try {
            if (strtoupper($method) === 'GET') {
                return $this->httpClient->get($url, $data);
            }

            return $this->httpClient->post($url, $data, [], [], $format);
        } catch (NetworkException $e) {
            $this->logger->error('Cloud printer network request failed', [
                'driver'  => $this->getDriverName(),
                'url'     => $url,
                'message' => $e->getMessage(),
            ]);

            return $this->formatResult(false, 'Request failed: ' . $e->getMessage());
        }
    }

    /**
     * 格式化结果集
     * @param bool $success 是否成功
     * @param string $message 消息
     * @param mixed $data 数据（厂商可能返回 string/array/null）
     * @return PrintResult
     */
    public function formatResult(bool $success, string $message, mixed $data = []): PrintResult
    {
        if ($data === null) {
            $data = [];
        } elseif (!is_array($data)) {
            $data = ['raw' => $data];
        }

        return new PrintResult($success, $message, $data);
    }
}
