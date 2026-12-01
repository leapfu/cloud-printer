<?php

namespace Leapfu\CloudPrinter\Tests\Unit\Cache;

use Leapfu\CloudPrinter\Cache\FileCache;
use PHPUnit\Framework\TestCase;

class FileCacheTest extends TestCase
{
    private string $dir;
    private FileCache $cache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir() . '/cloud_printer_cache_test_' . uniqid();
        $this->cache = new FileCache($this->dir);
    }

    protected function tearDown(): void
    {
        $this->cache->clear();
        if (is_dir($this->dir)) {
            @rmdir($this->dir);
        }
        parent::tearDown();
    }

    public function testSetGetAndHasWithNullValue()
    {
        $this->assertTrue($this->cache->set('k1', null));
        $this->assertTrue($this->cache->has('k1'));
        $this->assertNull($this->cache->get('k1', 'default'));
    }

    public function testMissingKeyReturnsDefault()
    {
        $this->assertFalse($this->cache->has('missing'));
        $this->assertSame('fallback', $this->cache->get('missing', 'fallback'));
    }
}
