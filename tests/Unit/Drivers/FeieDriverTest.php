<?php

namespace Leapfu\CloudPrinter\Tests\Unit\Drivers;

use Leapfu\CloudPrinter\Drivers\FeieDriver;
use Leapfu\CloudPrinter\Exceptions\NetworkException;
use Leapfu\CloudPrinter\Http\HttpClient;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;

class FeieDriverTest extends TestCase
{
    protected array $config = [
        'user' => 'test',
        'ukey' => 'test',
    ];

    public function testCanBeConstructed()
    {
        $http = $this->createMock(HttpClient::class);
        $logger = $this->createMock(LoggerInterface::class);
        $cache = $this->createMock(CacheInterface::class);
        $driver = new FeieDriver($this->config, $http, $logger, $cache);
        $this->assertInstanceOf(FeieDriver::class, $driver);
    }

    public function testGetDriverName()
    {
        $http = $this->createMock(HttpClient::class);
        $logger = $this->createMock(LoggerInterface::class);
        $cache = $this->createMock(CacheInterface::class);
        $driver = new FeieDriver($this->config, $http, $logger, $cache);
        $this->assertEquals('feie', strtolower($driver->getDriverName()));
    }

    public function testRequestSuccess()
    {
        $http = $this->createMock(HttpClient::class);
        $logger = $this->createMock(LoggerInterface::class);
        $cache = $this->createMock(CacheInterface::class);
        $http->method('post')->willReturn(['ret' => 0, 'msg' => 'ok', 'data' => 'order-1']);
        $driver = new FeieDriver($this->config, $http, $logger, $cache);
        $result = $driver->request('Open_printMsg', ['content' => 'test', 'sn' => 'sn1']);
        $this->assertTrue($result['success']);
        $this->assertSame(['raw' => 'order-1'], $result['data']);
    }

    public function testRequestUsesFormBodyFormat()
    {
        $http = $this->createMock(HttpClient::class);
        $logger = $this->createMock(LoggerInterface::class);
        $cache = $this->createMock(CacheInterface::class);

        $http->expects($this->once())
            ->method('post')
            ->with(
                $this->anything(),
                $this->callback(function (array $data) {
                    return isset($data['user'], $data['stime'], $data['sig'], $data['apiname'])
                        && $data['apiname'] === 'Open_printMsg';
                }),
                $this->anything(),
                $this->anything(),
                HttpClient::BODY_FORM
            )
            ->willReturn(['ret' => 0, 'msg' => 'ok', 'data' => []]);

        $driver = new FeieDriver($this->config, $http, $logger, $cache);
        $result = $driver->print(['content' => 'hello', 'sn' => 'sn123', 'copies' => 2]);
        $this->assertTrue($result['success']);
    }

    public function testRequestNetworkException()
    {
        $http = $this->createMock(HttpClient::class);
        $logger = $this->createMock(LoggerInterface::class);
        $cache = $this->createMock(CacheInterface::class);
        $http->method('post')->willThrowException(new NetworkException('Network error'));
        $driver = new FeieDriver($this->config, $http, $logger, $cache);
        $result = $driver->request('Open_printMsg', ['content' => 'test']);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Request failed', $result['message']);
    }

    public function testPrintMapsCopiesToTimes()
    {
        $http = $this->createMock(HttpClient::class);
        $logger = $this->createMock(LoggerInterface::class);
        $cache = $this->createMock(CacheInterface::class);

        $http->expects($this->once())
            ->method('post')
            ->with(
                $this->anything(),
                $this->callback(function (array $data) {
                    return ($data['times'] ?? null) == 3 && !isset($data['copies']);
                }),
                $this->anything(),
                $this->anything(),
                HttpClient::BODY_FORM
            )
            ->willReturn(['ret' => 0, 'msg' => 'ok', 'data' => []]);

        $driver = new FeieDriver($this->config, $http, $logger, $cache);
        $result = $driver->print([
            'content' => 'hello',
            'sn'      => 'sn123',
            'copies'  => 3,
        ]);
        $this->assertTrue($result['success']);
    }
}
