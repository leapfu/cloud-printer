# Changelog

## [1.0.3] - 2026-12-01

### 易用性

- `ReceiptBuilder::build()` 默认在文末补 3 行空行（有 `<CUT>` 时插在切刀前），可用 `trailingFeed()` / `feed()` 调整

## [1.0.2] - 2026-12-01

### 易用性

- 新增 `PrintResult`（`ArrayAccess` 兼容旧数组写法），提供 `ok()` / `message()` / `data()` 等
- 新增 `ParamNormalizer`，统一 `sn` / `content` / `copies` 到各厂商字段
- 新增 `ReceiptBuilder` 链式小票排版（`feie` / `xpyun` / `plain`），支持 `items()` / `keyValue()`
- 新增 `MockDriver` 本地模拟驱动（`history()` 可查调用记录）
- `CloudPrinter::fromArray()` / `fromFile()` / `receipt()` / `printText()` / `printTextAs()`
- 配置文件补充 Laravel env 键名约定与推荐用法文档
- `.gitignore` 忽略 `/logs/`、`/cache/`

## [1.0.1] - 2026-12-01

### 修复

- **飞鹅 / 易联云 / 佳博 / 快递100 / 中午云**：POST 改为 `application/x-www-form-urlencoded`，修复飞鹅返回「该帐号未注册」等问题
- **映美云**：POST 改为 `multipart/form-data`；修正 GetAccessToken / CheckPrinterEnableBind 路径
- **佳博云**：补齐 `reqTime` + `securityCode` 签名；修正成功码判定运算符优先级
- **优声云**：成功响应改用 `$result['retData']`，不再丢失业务数据
- **飞鹅 / 芯烨**：`formatResult` 兼容字符串型 `data`，避免 TypeError
- **快递100**：时间戳改为毫秒；`query()` 更名为 `cancel()`（保留 deprecated 别名）
- **中午云**：`printStatus` 方法参数改为 `GET`；默认 API 地址改为 `http://apis.zhongwu.co/`
- **Laravel**：Facade 命名空间、容器别名 `cloud_printer`、配置发布路径、`mergeConfigFrom`
- **网络异常**：驱动层统一转为 `{success:false}`，与 PHPUnit 约定一致
- **FileCache**：`has()` 对 `null` 值符合 PSR-16；增加键校验与文件锁
- **HttpClient**：非 JSON 响应显式报错；请求日志脱敏
- **CloudPrinter**：避免 PrinterException 重复包装；`setLogger`/`setCache` 清空驱动缓存
- **Config**：非法/缺失配置文件抛出明确异常
- 移除 `composer.json` 中的 `version` 字段（以 git tag 为准）

### 文档

- 补充各驱动 Content-Type / 主要参数对照
- 修正 ThinkPHP 集成说明中不存在的 `provider.php` 引用
- 明确统一返回值与异常策略

## [1.0.0] - 2024

- 首个正式版本：多驱动云小票打印 SDK，支持 Laravel / ThinkPHP
