<?php
require_once 'config.php';
require_once 'check_login.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $birthday = isset($_POST['birthday']) ? trim($_POST['birthday']) : '';
    $remarks = isset($_POST['remarks']) ? trim($_POST['remarks']) : '';
    
    if (empty($name) || empty($phone)) {
        $message = '姓名和手机号为必填项！';
        $messageType = 'error';
    } elseif (!preg_match('/^1[3-9]\d{9}$/', $phone)) {
        $message = '请输入有效的手机号码！';
        $messageType = 'error';
    } else {
        $checkStmt = $conn->prepare("SELECT id FROM members WHERE phone = ?");
        $checkStmt->bind_param("s", $phone);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        if ($checkResult->num_rows > 0) {
            $message = '该手机号已注册！';
            $messageType = 'error';
        } else {
            $joinDate = date('Y-m-d');
            $initialPoints = 100;
            $stmt = $conn->prepare("INSERT INTO members (name, phone, points, level, join_date, birthday, remarks) VALUES (?, ?, ?, '普通会员', ?, ?, ?)");
            $stmt->bind_param("ssisss", $name, $phone, $initialPoints, $joinDate, $birthday, $remarks);
            if ($stmt->execute()) {
                $memberId = $conn->insert_id;
                $pointsStmt = $conn->prepare("INSERT INTO points_log (member_id, change_amount, reason) VALUES (?, ?, '新会员注册赠送')");
                $pointsStmt->bind_param("ii", $memberId, $initialPoints);
                $pointsStmt->execute();
                $pointsStmt->close();
                $message = '会员添加成功！已赠送 ' . $initialPoints . ' 积分。';
                $messageType = 'success';
            } else {
                $message = '添加失败：' . $conn->error;
                $messageType = 'error';
            }
            $stmt->close();
        }
        $checkStmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>添加会员 - 茶芬</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-logo"><h2>茶芬</h2><p>会员管理系统</p></div>
        <ul class="sidebar-nav">
            <li><a href="index.php"><span class="icon">📋</span>会员列表</a></li>
            <li><a href="add_member.php" class="active"><span class="icon">➕</span>添加会员</a></li>
            <li><a href="order.php"><span class="icon">🧾</span>收银下单</a></li>
            <li><a href="sales_report.php"><span class="icon">📈</span>营业统计</a></li>
            <li><a href="ai_predict.php"><span class="icon">🤖</span>AI 预测</a></li>
            <li><a href="stock_manage.php"><span class="icon">📦</span>库存管理</a></li>
        </ul>
        <div class="sidebar-footer">
            <div class="admin-info">👤 <?= htmlspecialchars($current_admin_realname) ?></div>
            <a href="logout.php" class="logout-link" onclick="return confirm('确定退出登录吗？')">🚪 退出登录</a>
        </div>
    </div>

    <div class="main-content">
        <a href="index.php" class="back-link">← 返回会员列表</a>
        <div class="content-card">
            <h2 style="color:#1565c0;">➕ 添加新会员</h2>
            <?php if ($message): ?>
                <div style="padding:15px; border-radius:10px; margin-bottom:20px; background:<?= $messageType=='success'?'#e8f5e9':'#ffebee' ?>; color:<?= $messageType=='success'?'#2e7d32':'#c62828' ?>;"><?= $message ?></div>
            <?php endif; ?>
            <form method="post">
                <div class="form-group"><label>姓名 *</label><input type="text" name="name" required></div>
                <div class="form-group"><label>手机号 *</label><input type="tel" name="phone" required pattern="1[3-9]\d{9}"></div>
                <div class="form-group"><label>生日</label><input type="date" name="birthday"></div>
                <div class="form-group"><label>备注</label><textarea name="remarks" rows="3"></textarea></div>
                <button type="submit" class="btn btn-success">✅ 添加会员</button>
                <a href="index.php" class="btn" style="background:#999;">取消</a>
            </form>
        </div>
    </div>
</body>
</html>
<?php if (isset($conn)) $conn->close(); ?>