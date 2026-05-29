<?php
require_once 'config.php';
require_once 'check_login.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$memberId = intval($_GET['id']);

$stmt = $conn->prepare("SELECT name FROM members WHERE id = ?");
$stmt->bind_param("i", $memberId);
$stmt->execute();
$result = $stmt->get_result();
$member = $result->fetch_assoc();
$stmt->close();

if (!$member) {
    header("Location: index.php");
    exit();
}

if (isset($_POST['confirm']) && $_POST['confirm'] === 'yes') {
    $deleteStmt = $conn->prepare("DELETE FROM members WHERE id = ?");
    $deleteStmt->bind_param("i", $memberId);
    if ($deleteStmt->execute()) {
        $deleteStmt->close();
        header("Location: index.php?deleted=1");
        exit();
    } else {
        $error = "删除失败：" . $conn->error;
    }
    $deleteStmt->close();
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>删除会员 - 奶茶店管理系统</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-logo">
            <h2>🧋 茶芬</h2>
            <p>后台会员管理系统</p>
        </div>
        <ul class="sidebar-nav">
            <li><a href="index.php"><span class="icon">📋</span> 会员列表</a></li>
            <li><a href="add_member.php"><span class="icon">➕</span> 添加会员</a></li>
            <li><a href="order.php"><span class="icon">🧾</span> 收银下单</a></li>
            <li><a href="sales_report.php"><span class="icon">📈</span> 营业统计</a></li>
            <li><a href="ai_predict.php"><span class="icon">🤖</span>AI 预测</a></li>
            <li><a href="stock_manage.php"><span class="icon">📦</span> 库存管理</a></li>
        </ul>
    </div>

    <div class="main-content">
        <a href="index.php" class="back-link">← 返回首页</a>
        <div class="content-card" style="max-width:500px; margin:80px auto; text-align:center;">
            <h2 style="color:#c62828;">⚠️ 确认删除</h2>
            <p style="font-size:1.2em; margin:30px 0;">确定要删除会员 <strong><?= htmlspecialchars($member['name']) ?></strong> 吗？</p>
            <p style="color:#888; margin-bottom:30px;">此操作不可恢复，相关积分记录也将被删除。</p>
            <?php if (isset($error)): ?>
                <p style="color:#c62828; margin-bottom:20px;"><?= $error ?></p>
            <?php endif; ?>
            <form method="POST">
                <input type="hidden" name="confirm" value="yes">
                <button type="submit" class="btn btn-danger">确认删除</button>
                <a href="index.php" class="btn" style="background:#999;">取消</a>
            </form>
        </div>
    </div>
</body>
</html>
<?php if (isset($conn)) $conn->close(); ?>