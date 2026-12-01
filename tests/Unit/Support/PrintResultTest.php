<?php

namespace Leapfu\CloudPrinter\Tests\Unit\Support;

use Leapfu\CloudPrinter\Support\PrintResult;
use PHPUnit\Framework\TestCase;

class PrintResultTest extends TestCase
{
    public function testArrayAccessCompatibility()
    {
        $result = PrintResult::success('ok', ['order' => '1']);

        $this->assertTrue($result['success']);
        $this->assertSame('ok', $result['message']);
        $this->assertSame(['order' => '1'], $result['data']);
        $this->assertTrue($result->ok());
        $this->assertFalse($result->failed());
        $this->assertSame('ok', $result->message());
    }

    public function testToArrayAndJson()
    {
        $result = PrintResult::failure('boom', ['raw' => 'x']);
        $this->assertSame([
            'success' => false,
            'message' => 'boom',
            'data'    => ['raw' => 'x'],
        ], $result->toArray());
        $this->assertSame('x', $result->raw());
        $this->assertSame($result->toArray(), $result->jsonSerialize());
    }

    public function testReadOnly()
    {
        $this->expectException(\LogicException::class);
        $result = PrintResult::success();
        $result['success'] = false;
    }
}
