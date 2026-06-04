<?php
/**
 * Redis 连接模块
 * 用于设备监控数据
 */

require_once __DIR__ . '/../public/config.php';

function getRedis(): Redis {
    static $redis = null;
    if ($redis === null) {
        $redis = new Redis();
        try {
            $redis->connect(REDIS_HOST, REDIS_PORT);
        } catch (Exception $e) {
            if (DEBUG) {
                die("Redis连接失败: " . $e->getMessage());
            }
            die("缓存服务不可用。");
        }
    }
    return $redis;
}
