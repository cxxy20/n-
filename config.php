<?php
/**
 * 数据库连接配置
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');         // 替换为您的数据库用户名
define('DB_PASS', '');            // 替换为您的数据库密码
define('DB_NAME', 'milk_tea_shop');

// 创建数据库连接
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// 检查连接
if ($conn->connect_error) {
    die("数据库连接失败: " . $conn->connect_error);
}

// 设置字符集
$conn->set_charset("utf8mb4");

/**
 * 获取会员等级对应的样式类
 */
function getLevelClass($level) {
    switch ($level) {
        case '钻石会员':
            return 'level-diamond';
        case '金卡会员':
            return 'level-gold';
        case '银卡会员':
            return 'level-silver';
        default:
            return 'level-normal';
    }
}
?>