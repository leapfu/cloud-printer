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

namespace Leapfu\CloudPrinter\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\GuzzleException;
use Leapfu\CloudPrinter\Exceptions\NetworkException;
use Psr\Log\LoggerInterface;
use Psr\Log\LoggerAwareTrait;
use Psr\Log\NullLogger;

/**
 * HTTP 客户端封装类
 *
 * 处理所有与云打印服务商的HTTP通信
 */
class HttpClient implements \Psr\Log\LoggerAwareInterface
{
    use LoggerAwareTrait;

    public const BODY_JSON = 'json';
    public const BODY_FORM = 'form';
    public const BODY_MULTIPART = 'multipart';

    /**
     * @var Client Guzzle HTTP 客户端
     */
    protected Client $client;

    /**
     * @var array 默认请求选项
     */
    protected array $defaultOptions = [
        'connect_timeout' => 10,
        'timeout'         => 30,
        'http_errors'     => false,
        'verify'          => true,
    ];

    /**
     * 构造函数
     *
     * @param array $options Guzzle 客户端选项
     * @param LoggerInterface|null $logger 日志记录器，可选
     */
    public function __construct(array $options = [], LoggerInterface $logger = null)
    {
        $this->logger = $logger ?? new NullLogger();
        $this->client = new Client(array_merge($this->defaultOptions, $options));
    }

    /**
     * 发送 POST 请求
     *
     * @param string $url 请求URL
     * @param array $data 请求数据
     * @param array $headers 请求头
     * @param array $options 额外选项
     * @param string $bodyFormat 请求体格式：json|form|multipart
     * @return array
     * @throws NetworkException
     */
    public function post(
        string $url,
        array $data = [],
        array $headers = [],
        array $options = [],
        string $bodyFormat = self::BODY_JSON
    ): array {
        $options = array_merge($this->buildBodyOptions($data, $bodyFormat), [
            'headers' => $headers,
        ], $options);

        return $this->request('POST', $url, $options);
    }

    /**
     * 发送 GET 请求
     *
     * @param string $url 请求URL
     * @param array $query 查询参数
     * @param array $headers 请求头
     * @param array $options 额外选项
     * @return array
     * @throws NetworkException
     */
    public function get(string $url, array $query = [], array $headers = [], array $options = []): array
    {
        $options = array_merge([
            'query'   => $query,
            'headers' => $headers,
        ], $options);

        return $this->request('GET', $url, $options);
    }

    /**
     * 按格式组装 Guzzle 请求体选项
     *
     * @param array $data
     * @param string $bodyFormat
     * @return array
     */
    protected function buildBodyOptions(array $data, string $bodyFormat): array
    {
        return match ($bodyFormat) {
            self::BODY_FORM => ['form_params' => $data],
            self::BODY_MULTIPART => ['multipart' => $this->buildMultipart($data)],
            default => ['json' => $data],
        };
    }

    /**
     * 将关联数组转为 Guzzle multipart 结构
     *
     * @param array $data
     * @return array
     */
    protected function buildMultipart(array $data): array
    {
        $multipart = [];
        foreach ($data as $name => $contents) {
            if (is_array($contents)) {
                $contents = json_encode($contents, JSON_UNESCAPED_UNICODE);
            }
            $multipart[] = [
                'name'     => (string) $name,
                'contents' => $contents === null ? '' : (string) $contents,
            ];
        }

        return $multipart;
    }

    /**
     * 发送 HTTP 请求
     *
     * @param string $method 请求方法
     * @param string $url 请求URL
     * @param array $options 请求选项
     * @return array
     * @throws NetworkException 当请求失败时抛出异常
     */
    protected function request(string $method, string $url, array $options = []): array
    {
        $logContext = [
            'method'  => $method,
            'url'     => $url,
            'options' => $this->sanitizeOptionsForLog($options),
        ];

        try {
            $this->logger->debug('Sending HTTP request', $logContext);
            $response = $this->client->request($method, $url, $options);
            $statusCode = $response->getStatusCode();
            $body = $response->getBody()->getContents();

            $logContext['status_code'] = $statusCode;
            $logContext['response'] = $this->truncateForLog($body);

            if ($statusCode >= 200 && $statusCode < 300) {
                $this->logger->info('HTTP request successful', $logContext);
                $decoded = json_decode($body, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new NetworkException(
                        sprintf('Invalid JSON response: %s', $this->truncateForLog($body)),
                        $response,
                        $statusCode
                    );
                }

                return is_array($decoded) ? $decoded : ['data' => $decoded];
            }

            $this->logger->error('HTTP request failed with error response', $logContext);
            throw new NetworkException(
                sprintf('Request failed with status code %d: %s', $statusCode, $this->truncateForLog($body)),
                $response,
                $statusCode
            );
        } catch (NetworkException $e) {
            throw $e;
        } catch (RequestException $e) {
            $response = $e->getResponse();
            $statusCode = $response ? $response->getStatusCode() : 0;
            $body = $response ? $response->getBody()->getContents() : 'No response';

            $logContext['error'] = $e->getMessage();
            $logContext['response'] = $this->truncateForLog($body);
            $logContext['status_code'] = $statusCode;
            $this->logger->error('HTTP request failed with exception', $logContext);

            throw new NetworkException(
                sprintf('Request failed: %s', $e->getMessage()),
                $response,
                $e->getCode(),
                $e
            );
        } catch (GuzzleException $e) {
            $logContext['error'] = $e->getMessage();
            $this->logger->error('HTTP request failed with Guzzle exception', $logContext);

            throw new NetworkException(
                sprintf('Request failed: %s', $e->getMessage()),
                null,
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * 日志脱敏，避免输出密钥等敏感字段
     *
     * @param array $options
     * @return array
     */
    protected function sanitizeOptionsForLog(array $options): array
    {
        $sensitiveKeys = [
            'ukey', 'user_key', 'client_secret', 'app_secret', 'api_key', 'secret',
            'access_token', 'sign', 'sig', 'securityCode', 'devicesecret', 'key',
        ];

        $sanitize = function ($value) use (&$sanitize, $sensitiveKeys) {
            if (!is_array($value)) {
                return $value;
            }

            $result = [];
            foreach ($value as $key => $item) {
                if (is_string($key) && in_array($key, $sensitiveKeys, true)) {
                    $result[$key] = '***';
                } else {
                    $result[$key] = $sanitize($item);
                }
            }

            return $result;
        };

        return $sanitize($options);
    }

    /**
     * 截断过长日志内容
     *
     * @param string $content
     * @param int $maxLength
     * @return string
     */
    protected function truncateForLog(string $content, int $maxLength = 2000): string
    {
        if (strlen($content) <= $maxLength) {
            return $content;
        }

        return substr($content, 0, $maxLength) . '...(truncated)';
    }
}
