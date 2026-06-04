# SmartMES 蓝队修复手册

> 本手册面向蓝队安全运维人员，提供每个漏洞的代码级修复方案及网络/系统加固建议。

---

## 代码修复方案

### V-01: SQL注入修复

**位置**：`login.php`、`work_orders.php`、`admin/users.php`

**问题**：用户输入直接拼接到SQL语句，未使用参数化查询。

**修复前**：
```php
$sql = "SELECT id, username, role FROM users WHERE username = '$username' AND password = '$password'";
$result = $db->query($sql);
```

**修复后**：
```php
$stmt = $db->prepare("SELECT id, username, role FROM users WHERE username = ? AND password = ?");
$stmt->bind_param("ss", $username, $password);
$stmt->execute();
$result = $stmt->get_result();
```

**工单创建修复**：
```php
// 修复前
$sql = "INSERT INTO work_orders (order_no, product_name, quantity, status, created_by)
        VALUES ('$orderNo', '$productName', $quantity, '$status', $createdBy)";

// 修复后 (使用PDO)
$stmt = $pdo->prepare("INSERT INTO work_orders (order_no, product_name, quantity, status, created_by)
                       VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$orderNo, $productName, $quantity, $status, $createdBy]);
```

**搜索功能修复**：
```php
// 修复后
$stmt = $pdo->prepare("SELECT wo.*, u.username FROM work_orders wo
                       LEFT JOIN users u ON wo.created_by = u.id
                       WHERE wo.product_name LIKE ? OR wo.order_no LIKE ?");
$searchParam = "%$search%";
$stmt->execute([$searchParam, $searchParam]);
```

---

### V-02: 弱口令修复

**位置**：`users` 表

**问题**：
1. 密码明文存储
2. admin 用户密码为 `password`

**修复**：

```sql
-- 修改表结构，增加password_hash字段
ALTER TABLE users ADD COLUMN password_hash VARCHAR(255) AFTER password;

-- 更新已有用户（实际应用中通过脚本批量处理）
UPDATE users SET password_hash = '$2y$10$...' WHERE username = 'admin';

-- 删除明文密码列
ALTER TABLE users DROP COLUMN password;
```

**注册/修改密码代码修复**：
```php
// 使用 password_hash() 存储
$passwordHash = password_hash($_POST['password'], PASSWORD_BCRYPT, ['cost' => 12]);
$stmt = $pdo->prepare("INSERT INTO users (username, password_hash, email, role) VALUES (?, ?, ?, ?)");
$stmt->execute([$username, $passwordHash, $email, $role]);
```

**登录验证修复**：
```php
$stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password_hash'])) {
    // 登录成功
} else {
    // 登录失败
}
```

**密码策略**：
- 最小长度 8 位
- 至少包含大小写字母、数字、特殊字符
- 90天强制更换
- 不得使用最近5次历史密码

---

### V-03: 文件上传修复

**位置**：`upload.php`

**问题**：
1. 不校验文件类型
2. 不重命名文件
3. 上传目录可执行PHP

**代码修复**：
```php
// 白名单校验
$allowedExtensions = ['pdf', 'xls', 'xlsx', 'csv', 'docx', 'jpg', 'png'];
$allowedMimeTypes = [
    'application/pdf',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'text/csv',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'image/jpeg',
    'image/png',
];

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

if (!in_array($ext, $allowedExtensions) || !in_array($mime, $allowedMimeTypes)) {
    die("不允许的文件类型。");
}

// 随机重命名
$savedName = bin2hex(random_bytes(16)) . '.' . $ext;

// 存储到Web根目录外
$destPath = '/var/secure_uploads/' . $savedName;
move_uploaded_file($file['tmp_name'], $destPath);
```

**Apache配置加固**：
```apache
# 在 uploads 目录的 .htaccess 中
<Directory /var/www/html/uploads>
    php_flag engine off
    RemoveHandler .php .phtml .php3 .php4 .php5 .php7
    <FilesMatch "\.ph(p[3-7]?|tml|p)$">
        Deny from all
    </FilesMatch>
</Directory>
```

---

### V-04: 命令注入修复

**位置**：`diagnostic.php`

**问题**：`shell_exec()` 直接拼接用户输入。

**修复方案一：移除危险函数**
```php
// 直接删除 shell_exec 调用
// 改用 socket 方式实现 ping
$host = $_GET['ip'];
// 使用 fsockopen 测试端口连通性
$conn = @fsockopen($host, 80, $errno, $errstr, 3);
if ($conn) {
    echo "主机 $host:80 可达";
    fclose($conn);
} else {
    echo "主机 $host:80 不可达: $errstr";
}
```

**修复方案二：严格过滤（若MUST保留）**：
```php
$ip = $_GET['ip'];

// 白名单IP格式校验
if (!filter_var($ip, FILTER_VALIDATE_IP)) {
    die("非法IP格式。");
}

// 使用 escapeshellarg() 转义
$cmd = "ping -c 1 " . escapeshellarg($ip);
$output = shell_exec($cmd);
```

---

### V-05: 敏感信息泄露修复

**位置**：`config.php`

**问题**：`?debug=1` 输出数据库凭据。

**修复**：
```php
// 1. 移除 DEBUG 常量定义
// define('DEBUG', isset($_GET['debug']) && $_GET['debug'] == '1');  // 删除此行

// 2. 将敏感配置移至环境变量
define('DB_HOST', getenv('SM_MYSQL_HOST'));
define('DB_USER', getenv('SM_MYSQL_USER'));
define('DB_PASS', getenv('SM_MYSQL_PASS'));
define('DB_NAME', getenv('SM_MYSQL_DB'));

// 3. php.ini 配置
// display_errors = Off
// display_startup_errors = Off
// error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT
// log_errors = On
// error_log = /var/log/php_errors.log
```

**Apache配置**：
```apache
# 禁止访问 .env 文件
<FilesMatch "^\.env">
    Require all denied
</FilesMatch>
```

---

### V-06: 未授权访问修复

**位置**：`admin/` 目录下所有页面

**问题**：缺少身份验证和权限检查。

**修复**：每个后台页面开头增加中间件调用。
```php
// admin/index.php 和 admin/users.php 开头
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
requireAdmin();  // 额外要求管理员角色
```

**通用中间件方案**：
```php
// 创建一个统一的 admin_check.php 包含在 admin/ 目录所有文件中
<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../../includes/auth.php';

if (!isLoggedIn()) {
    $_SESSION['redirect'] = $_SERVER['REQUEST_URI'];
    header('Location: /login.php');
    exit;
}

if (!isAdmin()) {
    http_response_code(403);
    die("403 Forbidden: 需要管理员权限。");
}
```

---

### V-07: 反序列化漏洞修复

**位置**：`profile.php`

**问题**：`unserialize()` 处理不可信数据。

**修复**：
```php
// 1. 移除 unsearialize() 调用
// 删除整个 RCEExploit 类
// 删除 profile.php 中接受 ?data= 参数的逻辑

// 2. 如需传递用户配置，使用 JSON
if (isset($_GET['data'])) {
    $config = json_decode(base64_decode($_GET['data']), true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        die("数据格式错误。");
    }
    // 仅处理预期的键值
    $allowed = ['theme', 'lang', 'notify'];
    foreach ($config as $k => $v) {
        if (in_array($k, $allowed)) {
            // 白名单处理
        }
    }
}

// 3. PHP 7.4+ 可禁用危险的 unserialize
// php.ini: disable_functions = unserialize,shell_exec,system,passthru,exec,popen,proc_open
```

---

### V-08: HTTP头后门清除

**位置**：`index.php`

**问题**：通过特定HTTP头执行系统命令。

**修复**：
```php
// 1. 直接删除后门代码块
// 删除所有检查 X-Backdoor-Auth 和 X-Cmd 的逻辑

// 2. 部署WAF规则拦截可疑HTTP头
```

**ModSecurity规则**：
```apache
SecRule REQUEST_HEADERS:X-Backdoor-Auth "secret" "id:1001,deny,status:403,msg:'Backdoor attempt blocked'"
SecRule REQUEST_HEADERS:X-Cmd "@rx ." "id:1002,deny,status:403,msg:'Command injection via header'"
```

---

### V-09: SSH加固

**位置**：Docker容器 / 宿主机

**修复**：
```bash
# /etc/ssh/sshd_config
PermitRootLogin prohibit-password   # 禁止root密码登录
PasswordAuthentication no           # 禁止密码认证
PubkeyAuthentication yes            # 仅允许密钥登录
Port 2222                           # 修改默认端口
AllowUsers deployuser               # 限制登录用户
MaxAuthTries 3                      # 限制尝试次数
ClientAliveInterval 300
ClientAliveCountMax 0
```

**fail2ban配置**：
```ini
# /etc/fail2ban/jail.local
[sshd]
enabled = true
port = 2222
filter = sshd
logpath = /var/log/auth.log
maxretry = 3
bantime = 3600
findtime = 600
```

---

## 网络与系统加固

### DMZ区加固

1. **防火墙规则**：
   - 仅允许外部访问 DMZ 的 80/443 端口
   - 禁止 DMZ 主动发起对外连接
   - 限制 DMZ Web 到内网的连接仅限 3306/6379

```bash
# iptables 示例
iptables -A FORWARD -s 192.168.10.0/24 -d 192.168.30.10 -p tcp --dport 3306 -j ACCEPT
iptables -A FORWARD -s 192.168.10.0/24 -d 192.168.30.10 -p tcp --dport 6379 -j ACCEPT
iptables -A FORWARD -s 192.168.10.0/24 -d 192.168.30.0/24 -j DROP
iptables -A FORWARD -s 192.168.10.0/24 -d 192.168.20.0/24 -j DROP
```

2. **动态ARP检测 (DAI)**：
```bash
# 在交换机上启用DAI
ip arp inspection vlan 10
```

3. **禁止DMZ主机出站连接**（防止反弹shell和frp）：
```bash
iptables -A OUTPUT -d 外网 -j DROP
# 仅允许必要的DNS和NTP
iptables -A OUTPUT -p udp --dport 53 -j ACCEPT
iptables -A OUTPUT -p udp --dport 123 -j ACCEPT
```

### 办公区加固

1. **启用SMB签名**：
```powershell
Set-SmbServerConfiguration -EnableSMB1Protocol $false
Set-SmbServerConfiguration -EnableSMB2Protocol $true
Set-SmbServerConfiguration -RequireSecuritySignature $true
```

2. **禁用LLMNR和NBT-NS**：
```powershell
# 组策略
# Computer Configuration → Administrative Templates → Network → DNS Client
# Turn off multicast name resolution = Enabled

# 注册表
Set-ItemProperty -Path "HKLM:\SYSTEM\CurrentControlSet\Services\Dnscache\Parameters" -Name "EnableMulticast" -Value 0
```

3. **定期打补丁**：
```powershell
# WSUS或定期检查
Get-Hotfix | Sort-Object InstalledOn -Descending
```

### 核心区加固

1. **数据库访问白名单**：
```sql
-- MySQL用户绑定来源IP
ALTER USER 'mesuser'@'%' IDENTIFIED BY 'new_strong_password';
RENAME USER 'mesuser'@'%' TO 'mesuser'@'192.168.10.10';
FLUSH PRIVILEGES;
```

2. **数据库审计日志**：
```ini
# my.cnf
general_log = ON
general_log_file = /var/log/mysql/query.log
log_slow_queries = ON
```

3. **Redis安全配置**：
```bash
# redis.conf
requirepass StrongRedisPass123
rename-command FLUSHDB ""
rename-command FLUSHALL ""
rename-command CONFIG ""
bind 127.0.0.1 192.168.30.10
protected-mode yes
```

---

## 监控与检测

### IDS规则 (Snort/Suricata)

```
# 检测SQL注入
alert tcp $EXTERNAL_NET any -> $HTTP_SERVERS $HTTP_PORTS (
    msg:"SQL Injection Attempt";
    flow:to_server,established;
    content:"' OR '1'='1'"; nocase;
    sid:1000001;
)

# 检测Webshell上传
alert tcp $EXTERNAL_NET any -> $HTTP_SERVERS $HTTP_PORTS (
    msg:"Potential PHP Webshell Upload";
    flow:to_server,established;
    content:"eval"; nocase;
    content:"_POST"; nocase;
    sid:1000002;
)

# 检测frp流量
alert tcp any any -> any 7000 (
    msg:"frp Control Connection";
    sid:1000003;
)
```

### 日志审计

```bash
# 重点监控
tail -f /var/log/apache2/access.log | grep -E "OR.*=|unserialize|eval|shell_exec"
tail -f /var/log/mysql/query.log
tail -f /var/log/auth.log | grep "Failed password"
```

---

## 应急响应流程

### 发现Webshell后的处置

1. **隔离主机**：断开网络连接，保留内存和磁盘证据
2. **分析入口**：
   ```bash
   grep -r "shell.php\|cmd.php\|1.php" /var/log/apache2/access.log
   ```
3. **查找后门**：
   ```bash
   find /var/www -name "*.php" -newer /var/www/html/index.php -type f
   grep -r "eval\|base64_decode\|system\|shell_exec" /var/www/html/uploads/
   ```
4. **检查持久化**：
   ```bash
   crontab -l -u www-data
   cat /etc/crontab
   systemctl list-units --type=service | grep -v "^●"
   netstat -tlnp | grep -E ":(4444|5555|6666|7777|8888|9999)"
   ```
5. **恢复**：清理恶意文件，从备份恢复系统，修改所有凭据
6. **加固**：根据本文档应用所有修复方案

### 检查清单

| 检查项 | 命令 |
|--------|------|
| 可疑进程 | `ps aux --sort=-%mem \| head -20` |
| 网络连接 | `netstat -tlnp` / `ss -tlnp` |
| 计划任务 | `crontab -l -u www-data` |
| 新增用户 | `cat /etc/passwd \| grep -v nologin` |
| SSH登录记录 | `last -20` |
| 文件变更 | `find /var/www -mtime -1 -type f` |
| SUID文件 | `find / -perm -4000 -type f 2>/dev/null` |
