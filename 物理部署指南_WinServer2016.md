# SmartMES 物理部署指南 (Windows Server 2016)

> 本文档适用于在不使用 Docker 的情况下，将 SmartMES 靶场部署到 **Windows Server 2016** 物理服务器或虚拟机。

## 一、网络拓扑规划

```
外网攻击机(Kali)
       │
       ▼
═══ 边界防火墙 ═══ (仅开放 80/443)
       │
       ▼
┌─ DMZ 区 (192.168.10.0/24) ───────────────────────────┐
│  Web 服务器  (192.168.10.10)  WinSvr2016 + Apache+PHP │
│  DNS & 邮件  (192.168.10.20)  WinSvr2016 / Linux      │
└───────────────────────────────────────────────────────┘
       │  (防火墙: 仅允许 192.168.10.10 → 192.168.30.10:3306/6379)
       ▼
┌─ 内网办公区 (192.168.20.0/24) ───────────────────────┐
│  办公主机    (192.168.20.10)  Windows 10 (运维)        │
│  安全监控    (192.168.20.20)  Security Onion           │
└───────────────────────────────────────────────────────┘
       │  (防火墙: 办公区→核心区 允许)
       ▼
┌─ 内网核心区 (192.168.30.0/24) ───────────────────────┐
│  数据库      (192.168.30.10)  MySQL 5.7               │
│  缓存        (192.168.30.10)  Redis 6.x (同主机)      │
└───────────────────────────────────────────────────────┘
```

> 至少需要 **2 台主机/VM**：Web服务器 + 数据库服务器。办公PC可选。

---

## 二、Web 服务器部署 (192.168.10.10)

### 2.1 安装 Apache 2.4

```powershell
# 方法一: 使用 Apache Lounge 预编译包 (推荐)
# 1. 下载 VC++ Redistributable
#    https://aka.ms/vs/17/release/vc_redist.x64.exe

# 2. 下载 Apache 2.4
#    https://www.apachelounge.com/download/
#    选择 Win64 版本，例如 httpd-2.4.59-win64-VS17.zip

# 3. 解压到 C:\Apache24
# 4. 配置
notepad C:\Apache24\conf\httpd.conf
```

**`httpd.conf` 关键配置**：

```apache
# 修改服务器根路径 (第37行左右)
Define SRVROOT "C:/Apache24"
ServerRoot "${SRVROOT}"

# 修改监听端口
Listen 80

# 修改 DocumentRoot 指向项目 public 目录 (第251行左右)
DocumentRoot "D:/smart-mes/project/public"
<Directory "D:/smart-mes/project/public">
    Options Indexes FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>

# 确保加载 PHP 模块 (末尾添加)
LoadModule php_module "C:/php/php7apache2_4.dll"
<FilesMatch \.php$>
    SetHandler application/x-httpd-php
</FilesMatch>

# 设置默认首页
DirectoryIndex index.php index.html

# VULN (V-03): uploads 目录允许 PHP 执行（靶场故意不设置 php_flag engine off）
```

**安装服务并启动**：

```powershell
cd C:\Apache24\bin
httpd.exe -k install
httpd.exe -k start

# 或通过服务管理
net start Apache2.4
```

**检查**：访问 `http://localhost/` 应看到 Apache 默认页面。

---

### 2.2 安装 PHP 7.4

```powershell
# 1. 下载 PHP 7.4 (Thread Safe 版本)
#    https://windows.php.net/downloads/releases/
#    选择 php-7.4.33-Win32-vc15-x64.zip

# 2. 解压到 C:\php

# 3. 复制配置文件
copy C:\php\php.ini-production C:\php\php.ini
```

**`php.ini` 关键配置**：

```ini
# 启用扩展 (取消注释以下行)
extension_dir = "ext"
extension=mysqli
extension=mbstring
extension=fileinfo
extension=curl
extension=openssl

# Redis 扩展 (需额外下载)
# 从 https://pecl.php.net/package/redis 下载对应版本 php_redis.dll
# 放入 C:\php\ext\ 并添加:
extension=redis

# 靶场故意设置 (V-05)
display_errors = Off
display_startup_errors = Off
error_reporting = E_ALL & ~E_DEPRECATED

# 会话
session.save_handler = files
session.save_path = "C:\php\sessions"

# 上传大小限制
upload_max_filesize = 50M
post_max_size = 50M

# 时区
date.timezone = Asia/Shanghai
```

```powershell
# 创建 session 目录
mkdir C:\php\sessions

# 将 PHP 添加到 PATH
[Environment]::SetEnvironmentVariable("Path", $env:Path + ";C:\php", "Machine")
```

---

### 2.3 安装 Redis 扩展 (可选，用于设备监控)

```powershell
# 1. 下载 php_redis.dll 对应版本
#    https://pecl.php.net/package/redis
#    如 redis-5.3.7-7.4-nts-vc15-x64.zip (NTS版本)

# 2. 解压后复制 php_redis.dll 到 C:\php\ext\
# 3. 在 php.ini 添加: extension=redis

# 4. 重启 Apache
net stop Apache2.4
net start Apache2.4
```

---

### 2.4 部署项目源码

```powershell
# 将项目复制到 Web 服务器
# 假设部署目录为 D:\smart-mes
mkdir D:\smart-mes
xcopy /E project\* D:\smart-mes\project\

# 设置 uploads 目录权限 (IIS_IUSRS 或 Everyone)
icacls "D:\smart-mes\project\public\uploads" /grant Everyone:F /T

# 创建 Apache 需要的 includes 目录软链接或直接调整路径
```

> 注意：若 `includes/` 在 DocumentRoot 外，需调整 Apache 配置或直接将 includes 目录置于 `D:\smart-mes\project\` 下，并修改各 PHP 文件中 `require_once` 的路径。

---

### 2.5 Windows 防火墙配置

```powershell
# 开放 80 端口
New-NetFirewallRule -DisplayName "Apache HTTP 80" -Direction Inbound -Protocol TCP -LocalPort 80 -Action Allow

# 开放 SSH 22 端口 (V-09 弱口令靶场)
New-NetFirewallRule -DisplayName "SSH 22" -Direction Inbound -Protocol TCP -LocalPort 22 -Action Allow

# 查看规则
Get-NetFirewallRule -DisplayName "Apache*" | Select DisplayName, Enabled
```

---

## 三、数据库服务器部署 (192.168.30.10)

### 3.1 安装 MySQL 5.7

```powershell
# 1. 下载 MySQL 5.7 社区版 (MSI Installer)
#    https://dev.mysql.com/downloads/installer/
#    mysql-installer-community-5.7.44.0.msi

# 2. 运行安装程序，选择 "Server Only"
# 3. 设置 root 密码: rootpass456

# 4. 配置
#    - Port: 3306
#    - 不开启 "Open Firewall port for network access" (稍后手动配置)
#    - 字符集: utf8mb4
```

**创建数据库和用户**：

```sql
-- 使用 MySQL CLI 或 Workbench 连接
mysql -u root -p

-- 执行 init.sql
source D:/smart-mes/init.sql;

-- 或手动执行:
CREATE DATABASE IF NOT EXISTS smart_mes DEFAULT CHARACTER SET utf8mb4;
CREATE USER 'mesuser'@'192.168.10.10' IDENTIFIED BY 'mespass123';
GRANT ALL PRIVILEGES ON smart_mes.* TO 'mesuser'@'192.168.10.10';
FLUSH PRIVILEGES;

-- 然后执行 init.sql 中的建表和数据插入语句
```

**MySQL 配置文件 `my.ini`**：

```ini
[mysqld]
port=3306
bind-address=0.0.0.0                    # 监听所有网络接口
character-set-server=utf8mb4
collation-server=utf8mb4_unicode_ci

# VULN: 靶场故意开启 general_log (可被监控)
# general_log=ON
# general_log_file="D:/mysql-logs/query.log"
```

---

### 3.2 安装 Redis 6.x (Windows)

```powershell
# Windows 版 Redis 使用 Memurai 或 Microsoft Archive
# 推荐: https://github.com/microsoftarchive/redis/releases

# 1. 下载 Redis-x64-3.0.504.msi 或更高版本
# 2. 安装，端口保持 6379
# 3. 设为 Windows 服务自动启动

# 或使用 Memurai (更稳定，免费开发者版)
# https://www.memurai.com/get-memurai
```

**Redis 配置文件 `redis.windows.conf`**：

```ini
bind 0.0.0.0
port 6379
# VULN: 靶场不设密码，模拟未授权访问
# requirepass foobared
```

---

### 3.3 防火墙配置

```powershell
# 仅允许 Web 服务器 IP 访问 MySQL 和 Redis
New-NetFirewallRule -DisplayName "MySQL for Web" -Direction Inbound -Protocol TCP -LocalPort 3306 -RemoteAddress 192.168.10.10 -Action Allow

New-NetFirewallRule -DisplayName "Redis for Web" -Direction Inbound -Protocol TCP -LocalPort 6379 -RemoteAddress 192.168.10.10 -Action Allow
```

---

## 四、配置 Web 服务器连接数据库

修改 `D:\smart-mes\project\public\config.php`：

```php
define('DB_HOST', '192.168.30.10');      // 数据库服务器 IP
define('DB_USER', 'mesuser');
define('DB_PASS', 'mespass123');
define('DB_NAME', 'smart_mes');

define('REDIS_HOST', '192.168.30.10');   // Redis 与 MySQL 同主机
define('REDIS_PORT', 6379);
```

---

## 五、初始化系统

访问 Web 服务器：

```
# 初始化数据库表和数据
http://192.168.10.10/install.php

# 访问系统
http://192.168.10.10/
```

---

## 六、SSH 弱口令配置 (V-09)

**方式一：安装 OpenSSH Server**

```powershell
# Windows Server 2016 安装 OpenSSH (需下载)
# 或使用: https://github.com/PowerShell/Win32-OpenSSH/releases

# 安装后创建用户 root 并设置弱口令
net user root root /add
net localgroup Administrators root /add
```

**方式二：安装 Bitvise SSH Server**

```powershell
# 下载并安装 Bitvise SSH Server
# https://www.bitvise.com/ssh-server-download
# 创建用户 root 密码设为 root 或 123456
```

---

## 七、多网段物理部署检查清单

| 检查项 | Server | 命令/操作 | 预期 |
|--------|--------|-----------|------|
| Apache 运行 | Web | `net start Apache2.4` | 状态: 正在运行 |
| PHP 解析 | Web | 访问 `http://localhost/info.php` | 显示 phpinfo |
| MySQL 运行 | DB | `net start MySQL57` | 状态: 正在运行 |
| Redis 运行 | DB | `redis-cli ping` | PONG |
| Web → DB 连通 | Web | `ping 192.168.30.10` | 通 |
| DB 端口可达 | Web | 访问 `http://192.168.10.10/diagnostic.php?ip=192.168.30.10` | ping 通 |
| SQL 注入 | 外网 | 登录页输入 `admin' OR '1'='1' --` | 登录成功 |
| 文件上传 | 外网 | 上传 `shell.php` | 成功并可访问 |
| 命令注入 | 外网 | `diagnostic.php?ip=127.0.0.1; whoami` | 显示 www-data/NT Authority |
| SSH 爆破 | 外网 | `hydra -l root -P rockyou.txt ssh://192.168.10.10` | 可爆破成功 |

---

## 八、快速排错

| 问题 | 排查 |
|------|------|
| Apache 启动失败 | 检查 80 端口是否被占用：`netstat -ano \| findstr :80` |
| PHP 页面空白 | 检查 `php.ini` 错误设置，临时开启 `display_errors = On` |
| MySQL 连接失败 | 检查防火墙规则，`telnet 192.168.30.10 3306` |
| Redis 连接失败 | 确认 Redis 服务运行，`redis-cli -h 192.168.30.10 ping` |
| 文件上传失败 | 检查 uploads 目录权限 `icacls D:\smart-mes\project\public\uploads` |
| session 错误 | 确保 `C:\php\sessions` 目录存在且有写入权限 |
