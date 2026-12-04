# 纸条 · Sticker

> 一个可以自己部署的「一次性纸条」：把口令、私钥、内网地址这类不方便发在聊天里的东西，变成一条**会自己消失**的链接。

![创建纸条](docs/screenshot-create.png)

![查看纸条](docs/screenshot-view.png)

## 特性

- **设定有效期**：30 分钟 / 1 小时 / 1 天 / 3 天 / 7 天 / 30 天 / 永不过期
- **看完即焚**：查看页有「立即销毁」，销毁后连附图一起删除
- **密码保护**：可选访问密码，`password_hash()` 存储，不存明文
- **附图**：浏览器端压缩后再上传（最长边 1600px），图片不放公开目录，只能经 `note-image.php` 鉴权取用
- **纯单机**：没有账号系统、不接第三方、不发统计，数据就是 `notes/` 下的一个 JSON + 一张图
- **零依赖**：原生 PHP 8.1+，不需要 Composer 装运行时依赖，扔进任意 Apache/Nginx + PHP-FPM 就能跑

## 快速开始

### 方式一：Docker（推荐）

```bash
git clone https://github.com/0x101008/sticker.git
cd sticker
docker compose up -d      # 访问 http://localhost:8080
```

`notes/` 会用 volume 挂出来，容器重建不丢数据。

### 方式二：传统 LAMP / LNMP

```bash
git clone https://github.com/0x101008/sticker.git /var/www/sticker
mkdir -p /var/www/sticker/notes/img
chown -R www-data:www-data /var/www/sticker/notes
chmod 750 /var/www/sticker/notes /var/www/sticker/notes/img
```

Apache 需要 `AllowOverride All`（仓库自带 `.htaccess`）。如果用 Nginx + PHP-FPM，把下面的规则加进 server 块，**务必**保留 `notes` 的拒绝规则：

```nginx
location ^~ /notes/ { return 403; }
location ~ \.php$ {
    include        fastcgi_params;
    fastcgi_pass   unix:/run/php/php8.3-fpm.sock;
    fastcgi_param  SCRIPT_FILENAME $document_root$fastcgi_script_name;
}
```

建议顺便加上：`add_header X-Content-Type-Options nosniff always;` 与 `add_header Referrer-Policy no-referrer always;`。

## 安全设计

| 风险 | 处理方式 |
|---|---|
| 链接被聊天软件/爬虫**预取**导致纸条被误删 | 销毁必须带「本次会话已打开过该纸条」的标记，或创建时下发的一次性令牌（`?destroy=1&token=…`），裸 `GET` 不会删数据 |
| 纸条 JSON 被直接下载 | `notes/` 由 `.htaccess` + 独立 `.htaccess` 双重拒绝；Nginx 部署需手写 `location ^~ /notes/ { return 403; }` |
| 上传图片被写成 `.php` 造成 RCE | 只接受 `jpeg/png/gif/webp`，`getimagesizefromstring()` 二次校验真实内容，文件名由服务端生成 |
| 附图被未认证的人拿到 | 图片存在 `notes/img/`，由 `note-image.php` 校验「纸条存在 / 未过期 / 密码已通过」后才输出字节 |
| CSRF | 每个表单页生成一次性 `csrf_token`，`save_note.php` 严格比对 |
| 会话劫持 | `session_set_cookie_params()`：`HttpOnly` + `SameSite=Lax`，HTTPS 下自动 `Secure` |

> 提醒：纸条内容**没有端到端加密**，服务端是明文（只在磁盘上）。如果你连服务器管理员都不信任，这套东西不适合你 —— 用带 E2E 的方案。

## 目录结构

```
.
├── index.php            # 创建页（含附图上传）
├── save_note.php        # 落盘：校验、限长、图片白名单、生成销毁令牌
├── view.php             # 查看页：过期判断、密码校验、销毁入口
├── note-image.php       # 附图输出端点（鉴权后 readfile）
├── delete_note.php      # JSON 接口：令牌或「已看过」会话均可销毁
├── notes/               # 运行时数据（不入库）
│   ├── .htaccess        # 拒绝直接访问
│   └── img/             # 附图
├── css/ images/         # 静态资源
├── Dockerfile
├── docker-compose.yml
└── .github/workflows/ci.yml
```

## 开发

```bash
composer install          # 只装开发依赖（phpcs）
composer lint             # php -l 全量语法检查
composer cs               # 危险函数 / eval 检查
curl -s localhost:8080/index.php | head
```

CI 会跑三件事：全量 `php -l`、`phpcs`（禁 `eval/exec/shell_exec/system/passthru/popen`）、以及一轮冒烟测试（起内置服务器，验证创建页 200、无效 id 返回提示、`note-image.php` 无效 id 返回 404）。

## 已知限制

- 纸条按文件存储（`notes/<id>.json`），单机几千条没问题，不是高并发设计
- 过期纸条不会主动清理，需要自己加 cron（例如 `find notes -name '*.json' -mtime +30 -delete`）
- 附图统一转 JPEG 上传（GIF 会丢动画）
- 没有「查看次数」限制，只保证「看过的人可以销毁」

## 许可证

MIT
