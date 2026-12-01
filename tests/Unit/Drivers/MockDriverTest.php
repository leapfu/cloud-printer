<?php

namespace Leapfu\CloudPrinter\Tests\Unit\Drivers;

use Leapfu\CloudPrinter\CloudPrinter;
use Leapfu\CloudPrinter\Drivers\MockDriver;
use PHPUnit\Framework\TestCase;

class MockDriverTest extends TestCase
{
    public function testPrintSuccessAndHistory()
    {
        $printer = CloudPrinter::fromArray([
            'default' => 'mock',
            'drivers' => [
                'mock' => [
                    'fail'    => false,
                    'message' => 'ok-mock',
                ],
            ],
        ]);

        $result = $printer->printText('SN1', 'hello', 2);
        $this->assertTrue($result->ok());
        $this->assertSame('ok-mock', $result->message());

        /** @var MockDriver $mock */
        $mock = $printer->driver('mock');
        $this->assertCount(1, $mock->history());
        $this->assertSame('print', $mock->history()[0]['action']);
        $this->assertSame('SN1', $mock->history()[0]['params']['sn'] ?? null);
    }

    public function testPrintFailure()
    {
        $printer = CloudPrinter::fromArray([
            'default' => 'mock',
            'drivers' => [
                'mock' => [
                    'fail'    => true,
                    'message' => 'boom',
                ],
            ],
        ]);

        $result = $printer->printText('SN1', 'hello');
        $this->assertTrue($result->failed());
        $this->assertSame('boom', $result->message());
    }
}
