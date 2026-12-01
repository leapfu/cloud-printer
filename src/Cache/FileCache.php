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

namespace Leapfu\CloudPrinter\Cache;

use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException as PsrInvalidArgumentException;

/**
 * 简单文件缓存实现
 * 不依赖任何第三方缓存库，兼容性最好
 */
class FileCache implements CacheInterface
{
    protected string $cacheDir;
    protected string $namespace;

    public function __construct(string $cacheDir = '', string $namespace = 'cloud_printer')
    {
        $this->cacheDir = $cacheDir ?: sys_get_temp_dir() . '/cloud_printer_cache';
        $this->namespace = $namespace;

        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $this->validateKey($key);
        $payload = $this->readPayload($key);

        if ($payload === null) {
            return $default;
        }

        return $payload['value'];
    }

    public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
    {
        $this->validateKey($key);
        $filename = $this->getFilename($key);
        $expires = $this->calculateExpiry($ttl);

        $data = [
            'value'   => $value,
            'expires' => $expires,
            'exists'  => true,
        ];

        $encoded = json_encode($data);
        if ($encoded === false) {
            return false;
        }

        return file_put_contents($filename, $encoded, LOCK_EX) !== false;
    }

    public function delete(string $key): bool
    {
        $this->validateKey($key);
        $filename = $this->getFilename($key);

        if (file_exists($filename)) {
            return unlink($filename);
        }

        return true;
    }

    public function clear(): bool
    {
        $pattern = $this->cacheDir . '/' . $this->namespace . '_*';
        $files = glob($pattern) ?: [];

        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        return true;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $result = [];

        foreach ($keys as $key) {
            $result[$key] = $this->get($key, $default);
        }

        return $result;
    }

    public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
    {
        $success = true;

        foreach ($values as $key => $value) {
            if (!$this->set($key, $value, $ttl)) {
                $success = false;
            }
        }

        return $success;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        $success = true;

        foreach ($keys as $key) {
            if (!$this->delete($key)) {
                $success = false;
            }
        }

        return $success;
    }

    public function has(string $key): bool
    {
        $this->validateKey($key);

        return $this->readPayload($key) !== null;
    }

    /**
     * 读取有效缓存载荷；不存在或过期返回 null
     * 即使 value 为 null，只要键存在且未过期也视为命中（符合 PSR-16）
     *
     * @param string $key
     * @return array|null
     */
    protected function readPayload(string $key): ?array
    {
        $filename = $this->getFilename($key);

        if (!file_exists($filename)) {
            return null;
        }

        $raw = file_get_contents($filename);
        if ($raw === false) {
            return null;
        }

        $cached = json_decode($raw, true);
        if (!is_array($cached) || !array_key_exists('value', $cached) || !isset($cached['expires'])) {
            return null;
        }

        if ($cached['expires'] > 0 && time() > $cached['expires']) {
            @unlink($filename);
            return null;
        }

        return $cached;
    }

    protected function getFilename(string $key): string
    {
        $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $key);

        return $this->cacheDir . '/' . $this->namespace . '_' . $safeKey . '.cache';
    }

    protected function calculateExpiry(null|int|\DateInterval $ttl): int
    {
        if ($ttl === null) {
            return 0;
        }

        if (is_int($ttl)) {
            return $ttl > 0 ? time() + $ttl : 0;
        }

        if ($ttl instanceof \DateInterval) {
            $now = new \DateTimeImmutable();
            return $now->add($ttl)->getTimestamp();
        }

        return 0;
    }

    /**
     * @param string $key
     * @throws PsrInvalidArgumentException
     */
    protected function validateKey(string $key): void
    {
        if ($key === '' || preg_match('/[{}()\/\\\\@:]/', $key)) {
            throw new class ('Invalid cache key: ' . $key) extends \InvalidArgumentException implements PsrInvalidArgumentException {
            };
        }
    }
}
