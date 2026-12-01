<?php

namespace Leapfu\CloudPrinter\Tests\Unit\Support;

use Leapfu\CloudPrinter\Support\ParamNormalizer;
use PHPUnit\Framework\TestCase;

class ParamNormalizerTest extends TestCase
{
    public function testFeieMapsCopiesToTimes()
    {
        $out = ParamNormalizer::forPrint('feie', [
            'sn' => 'A',
            'content' => 'hi',
            'copies' => 2,
        ]);
        $this->assertSame(2, $out['times']);
        $this->assertArrayNotHasKey('copies', $out);
    }

    public function testYilianMapsSn()
    {
        $out = ParamNormalizer::forPrint('yilian', [
            'sn' => 'MC1',
            'content' => 'hi',
            'origin_id' => 'o1',
        ]);
        $this->assertSame('MC1', $out['machine_code']);
        $this->assertArrayNotHasKey('sn', $out);
    }

    public function testNativeFieldWins()
    {
        $out = ParamNormalizer::forPrint('poscom', [
            'sn' => 'from-sn',
            'deviceID' => 'native',
            'content' => 'c',
        ]);
        $this->assertSame('native', $out['deviceID']);
        $this->assertSame('c', $out['msgDetail']);
        $this->assertSame('2', $out['mode']);
    }

    public function testUshengAndZhongwu()
    {
        $out = ParamNormalizer::forPrint('usheng', [
            'sn' => 'D1',
            'content' => 'body',
        ]);
        $this->assertSame('D1', $out['deviceid']);
        $this->assertSame('body', $out['printdata']);
    }

    public function testJolimarkMapsSn()
    {
        $out = ParamNormalizer::forPrint('jolimark', [
            'sn' => 'JM1',
            'type' => 1,
        ]);
        $this->assertSame('JM1', $out['device_ids']);
    }
}
