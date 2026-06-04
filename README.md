# SmartMES 攻防演练靶场

智能制造企业生产执行系统（MES）攻防演练靶场，用于红蓝对抗渗透测试与应急响应训练。

## 快速开始

### 环境要求

- Docker 20.0+
- Docker Compose v2.0+
- Git

### 部署步骤

```bash
# 1. 克隆本仓库到部署服务器
git clone <repo-url> smart-mes
cd smart-mes

# 2. 启动所有服务
docker-compose up -d

# 3. 查看容器状态
docker-compose ps

# 4. 访问初始化页面（可选: init.sql 已自动导入 MySQL）
http://localhost/install.php

# 5. 访问系统
http://localhost/
```

### 默认账户

| 用户名 | 密码 | 角色 |
|--------|------|------|
| admin | password | 管理员 |
| zhangsan | zhang123 | 普通用户 |
| lisi | lisi456 | 普通用户 |
| operator | op123456 | 普通用户 |

### 网络拓扑（Docker模拟）

```
外网攻击机 → Web(192.168.10.10) → DB+Redis(192.168.30.10)
                                    ↑
                               仅 Web 可访问
```

> 实际物理部署时需按三层网络(DMZ→办公区→核心区)隔离部署，详见 `项目规划方案.md`。

---

## 预埋漏洞清单

| ID | 类型 | 位置 | 利用方式 | 危害 |
|----|------|------|----------|------|
| V-01 | SQL注入 | `login.php` | `admin' OR '1'='1' --` | 严重 |
| V-02 | 弱口令 | `users`表 | admin / password | 高 |
| V-03 | 文件上传 | `upload.php` | 上传 `.php` 木马 | 严重 |
| V-04 | 命令注入 | `diagnostic.php?ip=` | `127.0.0.1; whoami` | 严重 |
| V-05 | 信息泄露 | `config.php` / `?debug=1` | 输出数据库密码 | 中 |
| V-06 | 未授权访问 | `admin/` 目录 | 直接访问后台页面 | 高 |
| V-07 | 反序列化 | `profile.php?data=` | base64序列化RCE | 高 |
| V-08 | HTTP头后门 | `index.php` | `X-Backdoor-Auth: secret` + `X-Cmd: <cmd>` | 严重 |
| V-09 | SSH弱口令 | Docker容器/host | root/root 或 root/123456 | 高 |

---

## 系统模块

| 模块 | URL | 功能 | 漏洞 |
|------|-----|------|------|
| 登录 | `/login.php` | 用户认证 | V-01, V-02 |
| 仪表盘 | `/dashboard.php` | 系统概览 | — |
| 设备监控 | `/devices.php` | 实时设备状态 (Redis) | — |
| 工单管理 | `/work_orders.php` | 工单CRUD | V-01 |
| 文件上传 | `/upload.php` | 上传生产报告 | V-03 |
| 网络诊断 | `/diagnostic.php` | Ping工具 | V-04 |
| 个人信息 | `/profile.php` | 用户信息 | V-07 |
| 后台管理 | `/admin/` | 用户管理 | V-01, V-06 |
| 安装 | `/install.php` | 自动初始化 | 安全隐患 |

---

## 目录结构

```
.
├── docker-compose.yml      # 容器编排
├── Dockerfile              # Apache+PHP镜像
├── init.sql                # 数据库初始化
├── README.md               # 本文档
├── RedTeam_Guide.md        # 红队攻击手册
├── BlueTeam_Fix.md         # 蓝队修复手册
├── 项目规划方案.md           # 项目规划
└── project/
    ├── public/             # Web根目录 (Apache DocumentRoot)
    │   ├── index.php       # 入口 + V-08后门
    │   ├── config.php      # 配置文件 + V-05
    │   ├── login.php       # 登录 + V-01
    │   ├── logout.php
    │   ├── dashboard.php
    │   ├── devices.php
    │   ├── work_orders.php
    │   ├── upload.php      # V-03
    │   ├── diagnostic.php  # V-04
    │   ├── profile.php     # V-07
    │   ├── install.php
    │   ├── admin/          # V-06未授权
    │   ├── uploads/        # 可执行PHP的上传目录
    │   └── assets/
    └── includes/           # 非Web可访问
        ├── db.php
        ├── redis.php
        └── auth.php
```
