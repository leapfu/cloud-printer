# Cloud Printer

**Cloud Printer**（`leapfu/cloud-printer`）是一款高扩展性 PHP 云小票打印 SDK，统一封装飞鹅云、芯烨云、易联云、快递100、映美云、佳博云、中午云、优声云等主流云打印服务。

---

## 推荐写法（最快上手）

```php
use Leapfu\CloudPrinter\CloudPrinter;

$printer = CloudPrinter::fromArray([
    'default' => 'feie',
    'drivers' => [
        'feie' => [
            'user' => getenv('FEIE_USER') ?: '',
            'ukey' => getenv('FEIE_UKEY') ?: '',
        ],
    ],
]);

$content = CloudPrinter::receipt('feie')
    ->title('蓝斧咖啡')
    ->text('订单号：A10086')
    ->line()
    ->qr('https://www.leapfu.com')
    ->cut()
    ->build();

$result = $printer->printText('打印机SN', $content, 1);

if ($result->ok()) {
    echo '打印成功';
} else {
    echo $result->message();
}

// 旧写法仍然可用：
// if ($result['success']) { ... }
```

统一推荐参数：`sn` / `content` / `copies`（SDK 会按厂商自动映射）。

---

## 安装

```bash
composer require leapfu/cloud-printer
```

要求：PHP `>= 8.0`，扩展 `json`；建议开启 `curl` / `mbstring` / `openssl`。

---

## 初始化

```php
use Leapfu\CloudPrinter\CloudPrinter;

$printer = CloudPrinter::fromArray([
    'default'    => 'feie',
    'cache_path' => sys_get_temp_dir() . '/cloud_printer_cache',
    'log_path'   => sys_get_temp_dir() . '/cloud_printer_logs',
    'http'       => [
        'timeout'         => 30,
        'connect_timeout' => 10,
        'verify'          => true,
    ],
    'drivers'    => [
        'feie' => [
            'user' => '你的飞鹅账号',
            'ukey' => '你的UKEY',
        ],
        // 其他驱动见 config/config.php
    ],
]);

// 或从配置文件：
// $printer = CloudPrinter::fromFile(__DIR__ . '/cloudprint.php');
```

### 打印

```php
// 快捷方法
$result = $printer->printText('SN', '内容', 1);

// 指定驱动
$result = $printer->printTextAs('xpyun', 'SN', '内容', 1);

// 完整参数
$result = $printer->driver('feie')->print([
    'sn'      => 'SN',
    'content' => '内容',
    'copies'  => 1,
]);

// 动态代理到默认驱动
$result = $printer->print([
    'sn'      => 'SN',
    'content' => '内容',
    'copies'  => 1,
]);
```

### 返回值 `PrintResult`

```php
$result->ok();        // bool
$result->failed();    // bool
$result->message();   // string
$result->data();      // array
$result->raw();       // 标量订单号等
$result->toArray();   // ['success'=>..., 'message'=>..., 'data'=>...]

// 数组兼容
$result['success'];
$result['message'];
$result['data'];
```

网络错误不会向外抛出（除非直接使用 `HttpClient`），驱动会转为 `failed()`，`message` 以 `Request failed:` 开头。

---

## 小票排版 `ReceiptBuilder`

```php
$content = CloudPrinter::receipt('feie') // feie | xpyun | plain
    ->title('标题')
    ->bold('加粗')
    ->center('居中')
    ->text('正文')
    ->line('-', 32)
    ->qr('https://example.com')
    ->raw('<BR>')
    ->cut()
    ->build();
```

`build()` 默认会在文末自动补 **3 行空行**（若有 `<CUT>` 则插在切刀前），方便热敏纸走纸；可用 `->trailingFeed(0)` 关闭，或 `->feed(5)` 手动追加。

飞鹅 / 芯烨方言输出常用标签（`<CB>` / `<BR>` / `<QR>` / `<CUT>` 等）。优声、中午等若指令不同，可用 `plain` 或 `raw()` 自行拼内容。

```php
$content = CloudPrinter::receipt()
    ->title('蓝斧咖啡')
    ->items([
        ['name' => '拿铁', 'qty' => 1, 'price' => '18.00'],
        ['name' => '蛋糕', 'qty' => 2, 'price' => '32.00'],
    ])
    ->keyValue('合计', '50.00')
    ->qr('https://www.leapfu.com')
    ->cut()
    ->build();
```

### 本地 Mock 驱动

不连真实打印机时，把 `default` 设为 `mock`：

```php
$printer = CloudPrinter::fromArray([
    'default' => 'mock',
    'drivers' => [
        'mock' => ['fail' => false],
    ],
]);

$result = $printer->printText('SN001', 'hello');
/** @var \Leapfu\CloudPrinter\Drivers\MockDriver $mock */
$mock = $printer->driver('mock');
$mock->history(); // 查看调用记录
```

---

## 各驱动请求约定

| 驱动 | 厂商 | Content-Type | print 主要参数 |
|------|------|--------------|----------------|
| `feie` | 飞鹅云 | `application/x-www-form-urlencoded` | `sn`, `content`, `times`（兼容 `copies`） |
| `yilian` | 易联云 | `application/x-www-form-urlencoded` | `machine_code`（兼容 `sn`）, `content`, `origin_id` |
| `xpyun` | 芯烨云 | `application/json` | `sn`, `content`, `copies` |
| `kuaidi100` | 快递100 | `application/x-www-form-urlencoded` | 面单业务字段；`t` 为毫秒时间戳 |
| `usheng` | 优声云 | `application/json` | `deviceid`（兼容 `sn`）, `devicesecret`, `printdata`（兼容 `content`） |
| `zhongwu` | 中午云 | `application/x-www-form-urlencoded` | 同上；地址 `http://apis.zhongwu.co/` |
| `poscom` | 佳博云 | `application/x-www-form-urlencoded` | `deviceID`/`msgDetail`（兼容 `sn`/`content`），自动签名 |
| `jolimark` | 映美云 | `multipart/form-data` | 需 `type`（1–11）；`sn` → `device_ids` |
| `mock` | 本地模拟 | 无网络 | 任意；用于开发联调 |

> 扩展方法见 `src/Drivers/*Driver.php`。

### 飞鹅注意

公共参数：`user`, `stime`, `sig=SHA1(user+UKEY+stime)`, `apiname`。  
**必须表单提交**，不要用 JSON body，否则可能出现「该帐号未注册」。

### 映美 `type`

| type | 接口 |
|------|------|
| 1–11 | HtmlUrl / HtmlCode / HtmlToPic / GrayPic / Template / PointText / Express / RichHtml / Esc / File / FileByUrl |

---

## 框架集成

### Laravel

```bash
php artisan vendor:publish --provider="Leapfu\\CloudPrinter\\Laravel\\CloudPrinterServiceProvider" --tag=config
```

在 `.env` 中配置（键名见 `config/config.php` 顶部注释），例如：

```env
CLOUD_PRINTER_DEFAULT=feie
FEIE_USER=xxx
FEIE_UKEY=xxx
```

发布后的 `config/cloudprint.php` 请用 `env('FEIE_USER')` 等方式读取。

```php
use CloudPrinter;

CloudPrinter::printText('SN', '内容');
// 或
app('cloud_printer')->printText('SN', '内容');
```

### ThinkPHP

服务提供者：`Leapfu\CloudPrinter\ThinkPHP\CloudPrinterProvider`。

```php
app('cloud_printer')->printText('SN', '内容');
```

门面：`Leapfu\CloudPrinter\ThinkPHP\Facade\CloudPrinter`。

---

## 自定义驱动

```php
'drivers' => [
    'custom' => [
        'class'  => \App\Printers\MyDriver::class, // 继承 BaseDriver
        'key'    => '',
        'secret' => '',
    ],
],
```

子类可通过 `$this->bodyFormat` 指定 `json` / `form` / `multipart`。

---

## 安全性建议

- 账号、密钥放环境变量，勿提交仓库
- SDK 日志已对常见敏感字段脱敏

---

## 开发脚本

```bash
composer test
composer check-style
composer phpstan
```

---

## 贡献与支持

- Issue：https://github.com/leapfu/cloud-printer/issues
- 邮箱：leapfu@hotmail.com
- QQ 群：824070084（备注「云打印 SDK」）
- 官网：https://www.leapfu.com

## License

MIT
