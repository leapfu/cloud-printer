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

namespace Leapfu\CloudPrinter\Support;

/**
 * 将统一打印参数映射为各厂商字段
 *
 * 推荐统一入参：sn / content / copies / origin_id
 * 若同时传入厂商原生字段，原生字段优先（不被覆盖）。
 */
class ParamNormalizer
{
    /**
     * @param string $driver 驱动名，如 feie、yilian
     * @param array $params 原始参数
     * @return array
     */
    public static function forPrint(string $driver, array $params): array
    {
        return match (strtolower($driver)) {
            'feie' => self::mapFeie($params),
            'yilian' => self::mapYilian($params),
            'xpyun' => self::mapXpyun($params),
            'poscom' => self::mapPoscom($params),
            'usheng' => self::mapUsheng($params),
            'zhongwu' => self::mapZhongwu($params),
            'jolimark' => self::mapJolimark($params),
            'kuaidi100' => $params,
            default => $params,
        };
    }

    protected static function mapFeie(array $params): array
    {
        if (isset($params['copies']) && !isset($params['times'])) {
            $params['times'] = $params['copies'];
        }
        unset($params['copies']);

        return $params;
    }

    protected static function mapYilian(array $params): array
    {
        if (isset($params['sn']) && !isset($params['machine_code'])) {
            $params['machine_code'] = $params['sn'];
        }
        unset($params['sn'], $params['copies']);

        return $params;
    }

    protected static function mapXpyun(array $params): array
    {
        // 芯烨原生即为 sn / content / copies
        return $params;
    }

    protected static function mapPoscom(array $params): array
    {
        if (isset($params['sn']) && !isset($params['deviceID'])) {
            $params['deviceID'] = $params['sn'];
        }
        if (isset($params['content']) && !isset($params['msgDetail'])) {
            $params['msgDetail'] = $params['content'];
        }
        if (isset($params['copies']) && !isset($params['times'])) {
            $params['times'] = $params['copies'];
        }
        unset($params['sn'], $params['content'], $params['copies']);

        if (!isset($params['mode'])) {
            $params['mode'] = '2';
        }

        return $params;
    }

    protected static function mapUsheng(array $params): array
    {
        if (isset($params['sn']) && !isset($params['deviceid'])) {
            $params['deviceid'] = $params['sn'];
        }
        if (isset($params['content']) && !isset($params['printdata'])) {
            $params['printdata'] = $params['content'];
        }
        unset($params['sn'], $params['content'], $params['copies']);

        return $params;
    }

    protected static function mapZhongwu(array $params): array
    {
        return self::mapUsheng($params);
    }

    protected static function mapJolimark(array $params): array
    {
        if (isset($params['sn']) && !isset($params['device_ids'])) {
            $params['device_ids'] = $params['sn'];
        }
        unset($params['sn']);

        return $params;
    }
}
