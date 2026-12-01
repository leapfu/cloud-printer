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
//
// Laravel 发布到 config/cloudprint.php 后，可用 env() 读取，例如：
//   'default' => env('CLOUD_PRINTER_DEFAULT', 'feie'),
//   'drivers' => [
//       'feie' => [
//           'user' => env('FEIE_USER', ''),
//           'ukey' => env('FEIE_UKEY', ''),
//       ],
//   ],
//
// 建议的环境变量键名：
//   CLOUD_PRINTER_DEFAULT
//   FEIE_USER / FEIE_UKEY
//   YILIAN_CLIENT_ID / YILIAN_CLIENT_SECRET
//   XPYUN_USER / XPYUN_USER_KEY
//   KUAIDI100_KEY / KUAIDI100_SECRET
//   USHENG_APP_ID / USHENG_APP_SECRET
//   ZHONGWU_APP_ID / ZHONGWU_APP_SECRET
//   POSCOM_API_KEY / POSCOM_MEMBER_CODE
//   JOLIMARK_APP_ID / JOLIMARK_APP_SECRET
//

return [
    // 默认打印机类型
    'default'    => 'feie',
    // 缓存目录（安装到 vendor 后建议覆盖为业务可写目录）
    'cache_path' => sys_get_temp_dir() . '/cloud_printer_cache',
    // 日志目录
    'log_path'   => sys_get_temp_dir() . '/cloud_printer_logs',
    // HTTP客户端配置
    'http'       => [
        'timeout'         => 30,      // 请求超时时间(秒)
        'connect_timeout' => 10, // 连接超时时间(秒)
        'verify'          => true,      // 是否验证SSL证书
    ],

    // 打印机配置
    'drivers'    => [
        // 飞鹅云打印（表单 application/x-www-form-urlencoded）
        'feie'      => [
            'user' => '',  // 飞鹅云后台注册的账号
            'ukey' => '',  // 飞鹅云后台生成的UKEY
        ],

        // 易联云打印（表单）
        'yilian'    => [
            'client_id'     => '',  // 易联云应用ID
            'client_secret' => '', // 易联云应用密钥
        ],

        // 芯烨云打印（JSON）
        'xpyun'     => [
            'user'     => '',     // 芯烨云账号
            'user_key' => '', // 芯烨云用户密钥
        ],

        // 快递100云打印（表单，t 为毫秒时间戳）
        'kuaidi100' => [
            'key'    => '',    // 快递100应用key
            'secret' => '', // 快递100应用密钥
        ],

        // 优声云打印（JSON）
        'usheng'    => [
            'app_id'     => '',    // 优声云应用key
            'app_secret' => '', // 优声云应用密钥
        ],

        // 中午云打印（表单）
        'zhongwu'   => [
            'app_id'     => '',    // 中午云应用key
            'app_secret' => '', // 中午云应用密钥
        ],

        // 佳博云打印（表单，需 securityCode）
        'poscom'    => [
            'api_key'     => '',         // 接口密钥
            'member_code' => '',      // 商户编码
        ],

        // 映美云打印（multipart/form-data）
        'jolimark'  => [
            'app_id'     => '',     // 映美云应用ID
            'app_secret' => '', // 映美云应用密钥
        ],

        // 本地 Mock（不发真实请求，便于联调）
        'mock'      => [
            'fail'    => false,
            'message' => 'Mock print success',
        ],

        // 自定义驱动示例（取消注释并填写 class）
        // 'custom' => [
        //     'class'  => \App\Printers\MyDriver::class, // 须实现 PrinterInterface / 继承 BaseDriver
        //     'key'    => '',
        //     'secret' => '',
        // ],
    ],
];
