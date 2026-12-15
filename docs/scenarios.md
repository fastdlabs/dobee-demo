# Demo Scenarios

本文档覆盖 `fastd/dobee-demo` 当前注册的场景、页面和调用方式。

## 首页预览

建议通过 CGI 访问首页：

```text
http://127.0.0.1:8099/demo/index.html
```

- 点击左侧 Demo 在中间 iframe 展示，不跳转
- HTML 页面使用当前 URL 的 CGI 域名
- 右侧切换 API 目标：
  - CGI：当前 URL 域名
  - Swoole：`config/swoole.php` 的 http host/port

## 启动

### Swoole

```bash
php bin/server start
```

默认 HTTP 端口为 `9527`，API 示例前缀为 `http://127.0.0.1:9527`。

### CGI

```bash
php -S 127.0.0.1:8099 -t web
```

CGI API 示例前缀为 `http://127.0.0.1:8099`。

## 路由清单

| 方法 | 路由 | 页面 | 说明 |
|---|---|---|---|
| GET | `/session` | - | Session 访问计数、flash、CSRF token |
| GET/POST | `/session-security-demo` | `session-security.html` | CSRF 校验与注销 |
| GET | `/di-demo` | `di.html` | 构造器注入 Controller + Middleware |
| GET | `/middleware-demo` | `middleware.html` | RequestId / 响应耗时 |
| GET | `/sse` | `sse.html` | SSE 流式推送 |
| POST | `/ai/mock-stream` | `ai.html` | 模拟 AI SSE 输出 |
| GET | `/cache-demo` | `cache.html` | file cache 读写与命中 |
| GET | `/cache-manage-demo` | `cache-manage.html` | 缓存 set/get/delete/miss |
| GET | `/db-demo` | `database.html` | SQLite 写入与访问计数 |
| GET | `/db-transaction-demo` | `db-transaction.html` | 事务回滚 |
| GET | `/swoole-demo` | `swoole.html` | CGI / Swoole 运行时信息 |
| GET | `/parallel-demo` | `parallel.html` | 运行时自适应的协程并发 |
| GET/POST | `/request-demo` | `request.html` | query / header / cookie / body |
| GET | `/cookie-demo` | `cookie.html` | Cookie 写入与读取 |
| POST | `/upload-demo` | `upload.html` | multipart 上传（1MB、类型白名单） |
| GET | `/download-demo` | `download.html` | 流式 CSV 下载 |
| GET | `/event-demo` | `event.html` | 自定义 PSR-14 事件 |
| GET | `/response-demo` | `response.html` | 200 / 201 / 302 |
| GET | `/error-demo` | `error.html` | 404 / 500 异常处理 |
| GET | `/config-demo` | `config.html` | 配置与运行时信息 |
| GET/OPTIONS | `/cors-demo` | `cors.html` | CORS / OPTIONS 预检 |
| GET | `/demo/{page}` | `index.html` 等 | 静态演示页面 |

## HTTP 基础

### 请求信息

每个 Demo 页面右下角会显示页面域名、实际 API 域名和最近请求；请求页还会显示完整的实际请求 URL、method、headers、body 和响应。

```bash
curl -X POST 'http://127.0.0.1:9527/request-demo?hello=world' \
  -H 'Content-Type: application/json' \
  -H 'X-Demo: request-demo' \
  -d '{"name":"fastd"}'
```

### Cookie

```bash
curl -i http://127.0.0.1:9527/cookie-demo
curl -i -H 'Cookie: demo_visits=1' http://127.0.0.1:9527/cookie-demo
```

### 文件上传

```bash
curl -F 'file=@README.md' http://127.0.0.1:9527/upload-demo
```

文件会保存到宿主的 `runtime/uploads`。

限制：最大 1MB；允许 `text/plain`、`text/csv`、`image/png`、`image/jpeg`。

### 文件下载

```bash
curl -OJ http://127.0.0.1:9527/download-demo
```

### 响应状态 / 重定向

```bash
curl -i http://127.0.0.1:9527/response-demo
curl -i 'http://127.0.0.1:9527/response-demo?type=created'
curl -i 'http://127.0.0.1:9527/response-demo?type=redirect'
```

### 异常处理

```bash
curl -i 'http://127.0.0.1:9527/error-demo?type=not_found'
curl -i http://127.0.0.1:9527/error-demo
```

### CORS / OPTIONS

```bash
curl -i -X OPTIONS http://127.0.0.1:9527/cors-demo \
  -H 'Origin: https://demo.example' \
  -H 'Access-Control-Request-Method: GET'
```

## Swoole / 协程

```bash
curl http://127.0.0.1:9527/parallel-demo
```

- CGI：串行执行
- Swoole：协程并发

返回字段：

```json
{
  "concurrent": true,
  "elapsed_ms": 121.5,
  "data": {
    "user": {},
    "orders": {},
    "notifications": {}
  }
}
```

`concurrent` 由运行时自动判断，业务代码不需要写 `if (Swoole)`。

## 事件 / 配置

### 自定义事件

```bash
curl http://127.0.0.1:9527/event-demo
```

返回：

- 事件类
- 消息
- 处理该事件的 Listener 列表

### 配置 / 运行时

```bash
curl http://127.0.0.1:9527/config-demo
```

## 协程适配

```bash
curl http://127.0.0.1:9527/coroutine-demo
curl -H 'X-Request-Id: demo-1' http://127.0.0.1:9527/context-demo
curl http://127.0.0.1:9527/http-client-demo
```

- `/coroutine-demo`：返回 runtime、协程 id、DB 连接对象 id、Cache Adapter id、上下文和 Client 绑定状态
- `/context-demo`：返回 RequestContextMiddleware 注入的 request id / trace id
- `/http-client-demo`：不传 `url` 时只解析 Client；传 `?url=https://example.com/` 时实际发送 PSR-18 请求
- FPM 使用 cURL Client，Swoole 协程使用 SwooleClient
- 旧版依赖没有上下文中间件或 ClientFactory 时，示例会返回可用性字段，不导致 500

## WebSocket

WebSocket 是独立 Swoole 服务，不影响现有 HTTP Server：

```bash
php bin/console demo:websocket
# ws://127.0.0.1:9530
```

页面：

```text
http://127.0.0.1:8099/demo/websocket.html
```

消息协议：

```text
{"type":"ping"}
{"type":"echo","message":"hello"}
{"type":"broadcast","message":"to-all"}
```

页面默认读取 `window.__DEMO_RUNTIME__.ws_base`。FPM 下请使用 SSE/轮询降级。

## 数据 / 缓存

```bash
curl http://127.0.0.1:9527/cache-demo
curl http://127.0.0.1:9527/db-demo
curl http://127.0.0.1:9527/db-transaction-demo
```

`/db-transaction-demo` 会在事务中主动抛异常，验证 `before === after`。

## Console / Process

```bash
php bin/console demo:hello
php bin/process
```

Demo 注册了两个 Worker：

```text
demo
demo-2
```

## 静态页面

入口：

```text
/demo/index.html
```

包括：

```text
request.html
cookie.html
upload.html
session-security.html
download.html
event.html
response.html
error.html
config.html
cors.html
db-transaction.html
parallel.html
coroutine.html
process.html
http-client.html
redis-session.html
```

## 外部依赖说明

以下页面是使用说明，不会在 demo 中强制创建外部依赖：

- `http-client.html`：PSR-18 `ClientInterface` / `ClientFactory` 用法；FPM 使用 cURL，Swoole 使用 SwooleClient
- `redis-session.html`：Redis Session 配置，要求 `ext-redis`、`fastd/http >= 8.2` 和可用 Redis 服务

## 测试

在 `fastd/dobee-demo` 仓库根目录：

```bash
php vendor/bin/phpunit
```

当前测试覆盖路由、页面、事件、上传、下载、CORS、事务和安装脚本。
