<?php
require_once 'config.php';
require_once 'check_login.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $new_stock = isset($_POST['stock']) ? intval($_POST['stock']) : 0;

    if ($product_id > 0 && $new_stock >= 0) {
        $stmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
        $stmt->bind_param("ii", $new_stock, $product_id);
        if ($stmt->execute()) {
            $message = '库存更新成功！';
            $messageType = 'success';
        } else {
            $message = '更新失败：' . $conn->error;
            $messageType = 'error';
        }
        $stmt->close();
    } else {
        $message = '参数错误！';
        $messageType = 'error';
    }
}

$products = $conn->query("SELECT id, name, price, category, stock FROM products ORDER BY category, name");
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>库存管理 - 茶芬</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .stock-input { width: 80px; padding: 5px; text-align: center; border: 1px solid #ccc; border-radius: 6px; }
        .low-stock { color: #e53935; font-weight: bold; }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-logo"><h2>茶芬</h2><p>会员管理系统</p></div>
        <ul class="sidebar-nav">
            <li><a href="index.php"><span class="icon">📋</span>会员列表</a></li>
            <li><a href="add_member.php"><span class="icon">➕</span>添加会员</a></li>
            <li><a href="order.php"><span class="icon">🧾</span>收银下单</a></li>
            <li><a href="sales_report.php"><span class="icon">📈</span>营业统计</a></li>
            <li><a href="ai_predict.php"><span class="icon">🤖</span>AI 预测</a></li>
            <li><a href="stock_manage.php" class="active"><span class="icon">📦</span>库存管理</a></li>
        </ul>
        <div class="sidebar-footer">
            <div class="admin-info">👤 <?= htmlspecialchars($current_admin_realname) ?></div>
            <a href="logout.php" class="logout-link" onclick="return confirm('确定退出登录吗？')">🚪 退出登录</a>
        </div>
    </div>

    <div class="main-content">
        <a href="index.php" class="back-link">← 返回首页</a>
        <div class="content-card">
            <h2 style="color:#1565c0;">📦 库存管理</h2>
            <?php if ($message): ?>
                <div style="padding:15px; border-radius:10px; margin-bottom:20px; background:<?= $messageType=='success'?'#e8f5e9':'#ffebee' ?>; color:<?= $messageType=='success'?'#2e7d32':'#c62828' ?>;"><?= $message ?></div>
            <?php endif; ?>
            <table>
                <thead><tr><th>商品名称</th><th>分类</th><th>单价</th><th>库存数量</th><th>操作</th></tr></thead>
                <tbody>
                    <?php while($p = $products->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($p['name']) ?></td>
                        <td><?= htmlspecialchars($p['category']) ?></td>
                        <td>¥<?= number_format((float)$p['price'], 2) ?></td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <input type="number" name="stock" value="<?= $p['stock'] ?>" class="stock-input" min="0" required>
                        </td>
                        <td>
                                <button type="submit" name="update_stock" class="btn btn-sm btn-primary">保存</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php if ($products->num_rows == 0): ?>
                <p style="text-align:center; color:#888; padding:30px;">暂无商品数据</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?>