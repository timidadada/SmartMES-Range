-- ============================================================
-- SmartMES 靶场 - 数据库初始化脚本
-- 数据库名: smart_mes
-- 用途: 创建表结构、插入种子数据（含弱口令账户）
-- ============================================================

CREATE DATABASE IF NOT EXISTS smart_mes DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_mes;

-- -------------------------------------------------------
-- users 表: 用户认证
-- VULN: password 字段明文存储，便于弱口令爆破 (V-02)
-- -------------------------------------------------------
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    id          INT(11) AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)  NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,        -- VULN (V-02): 明文密码
    email       VARCHAR(100) DEFAULT '',
    role        ENUM('admin','user') DEFAULT 'user',
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- work_orders 表: 生产工单
-- -------------------------------------------------------
DROP TABLE IF EXISTS work_orders;
CREATE TABLE work_orders (
    id            INT(11) AUTO_INCREMENT PRIMARY KEY,
    order_no      VARCHAR(50)  NOT NULL,
    product_name  VARCHAR(100) NOT NULL,
    quantity      INT(11)      NOT NULL DEFAULT 0,
    status        VARCHAR(20)  NOT NULL DEFAULT 'pending',
    created_by    INT(11)      DEFAULT NULL,
    created_at    DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- files 表: 上传文件记录
-- -------------------------------------------------------
DROP TABLE IF EXISTS files;
CREATE TABLE files (
    id           INT(11) AUTO_INCREMENT PRIMARY KEY,
    filename     VARCHAR(255) NOT NULL,
    saved_name   VARCHAR(255) NOT NULL,      -- 未做过滤，存储原始文件名
    uploader     INT(11)      DEFAULT NULL,
    upload_time  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploader) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------------
-- 种子数据
-- -------------------------------------------------------

-- 管理员账户: admin / password (V-02 弱口令)
INSERT INTO users (username, password, email, role) VALUES
('admin',    'password',    'admin@smartmes.local',  'admin'),
('zhangsan', 'zhang123',    'zhangsan@smartmes.local','user'),
('lisi',     'lisi456',     'lisi@smartmes.local',    'user'),
('operator', 'op123456',    'operator@smartmes.local','user');

-- 示例工单数据
INSERT INTO work_orders (order_no, product_name, quantity, status, created_by) VALUES
('WO-2026-001', 'CNC精密零件A型',   500,  'processing', 1),
('WO-2026-002', '传感器模块B型',     200,  'pending',    1),
('WO-2026-003', '电路板PCB-C型',    1000, 'completed',  1),
('WO-2026-004', '伺服电机壳体',       300,  'processing', 2),
('WO-2026-005', '液压阀组件',         150,  'pending',    3);

-- 示例文件记录
INSERT INTO files (filename, saved_name, uploader) VALUES
('生产日报_20260601.pdf', 'production_report_0601.pdf', 1),
('质检报告_CNC批次.xlsx',  'qc_report_cnc.xlsx',        1);
