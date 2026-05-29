<?php
require_once 'config.php';
require_once 'check_login.php';
require_once 'ai_helper.php';

$products = $conn->query("SELECT id, name, stock FROM products");

$predictionData = array();
$warnings = array();

while ($product = $products->fetch_assoc()) {
    $productName = $product['name'];
    $stock = $product['stock'];

    $sql = "SELECT SUM(oi.quantity) as total_qty 
            FROM order_items oi 
            JOIN orders o ON oi.order_id = o.id 
            WHERE oi.product_name = ? 
              AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $productName);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $totalSold = isset($result['total_qty']) ? (int)$result['total_qty'] : 0;  // 替换了 ??
    $stmt->close();

    $avgDaily = $totalSold / 7;
    $predicted3Days = ceil($avgDaily * 3);

    $predictionData[] = array(
        'name' => $productName,
        'stock' => $stock,
        'sold_7days' => $totalSold,
        'predicted_3days' => $predicted3Days,
        'need_restock' => ($predicted3Days > $stock),
        'suggest_qty' => max(0, $predicted3Days - $stock)
    );

    if ($predicted3Days > $stock) {
        $warnings[] = "{$productName}: 预测销量{$predicted3Days}杯，库存{$stock}杯，需补货" . ($predicted3Days - $stock) . "杯";
    }
}

$prompt = "你是奶茶店库存管理专家。请根据以下数据生成一段简洁的库存预警报告，包含预测销量和补货建议。数据：\n";
foreach ($predictionData as $item) {
    $prompt .= "{$item['name']} - 库存{$item['stock']}杯，近7天销量{$item['sold_7days']}杯，预测未来3天销量{$item['predicted_3days']}杯\n";
}
$aiReport = callAI($prompt);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>AI 销量预测 - 茶芬</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .report-text { background: #f8faff; padding: 20px; border-radius: 12px; white-space: pre-line; margin: 15px 0; }
        .warning-row { background: #fff3e0; }
        .warning-row td:first-child::before { content: "⚠️ "; }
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
            <li><a href="ai_predict.php" class="active"><span class="icon">🤖</span>AI 预测</a></li>
            <li><a href="stock_manage.php"><span class="icon">📦</span>库存管理</a></li>
        </ul>
        <div class="sidebar-footer">
            <div class="admin-info">👤 <?= htmlspecialchars($current_admin_realname) ?></div>
            <a href="logout.php" class="logout-link" onclick="return confirm('确定退出登录吗？')">🚪 退出登录</a>
        </div>
    </div>

    <div class="main-content">
        <a href="index.php" class="back-link">← 返回首页</a>
        <div class="content-card">
            <h2 style="color:#1565c0;">🤖 AI 销量预测与库存提醒</h2>

            <div class="report-text">
                <strong>AI 智能分析报告</strong>
                <div><?= nl2br(htmlspecialchars($aiReport)) ?></div>
            </div>

            <h3>商品销量预测明细（未来3天）</h3>
            <table>
                <thead><tr><th>商品名称</th><th>当前库存</th><th>近7天销量</th><th>预测销量</th><th>状态</th><th>建议补货</th></tr></thead>
                <tbody>
                    <?php foreach ($predictionData as $item): ?>
                    <tr class="<?= $item['need_restock'] ? 'warning-row' : '' ?>">
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td><?= $item['stock'] ?></td>
                        <td><?= $item['sold_7days'] ?></td>
                        <td><?= $item['predicted_3days'] ?></td>
                        <td><?= $item['need_restock'] ? '库存不足' : '库存充足' ?></td>
                        <td><?= $item['need_restock'] ? $item['suggest_qty'] . ' 杯' : '-' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>