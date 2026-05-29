<?php
require_once 'config.php';
require_once 'check_login.php';
require_once 'ai_helper.php';

$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

$today = date('Y-m-d');
$stmt = $conn->prepare("SELECT COUNT(*) as order_count, SUM(actual_amount) as total_sales, SUM(points_earned) as total_points FROM orders WHERE order_date = ?");
$stmt->bind_param("s", $today);
$stmt->execute();
$todayStats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$orderQuery = "SELECT o.*, m.name as member_name, m.phone FROM orders o LEFT JOIN members m ON o.member_id = m.id WHERE o.order_date = ? ORDER BY o.created_at DESC";
$stmt = $conn->prepare($orderQuery);
$stmt->bind_param("s", $date);
$stmt->execute();
$ordersResult = $stmt->get_result();
$orders = array();
while ($row = $ordersResult->fetch_assoc()) {
    $itemStmt = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $itemStmt->bind_param("i", $row['id']);
    $itemStmt->execute();
    $itemsResult = $itemStmt->get_result();
    $row['items'] = $itemsResult->fetch_all(MYSQLI_ASSOC);
    $itemStmt->close();
    $orders[] = $row;
}
$stmt->close();

$rangeStats = null;
if ($start_date && $end_date) {
    $rangeStmt = $conn->prepare("SELECT COUNT(*) as order_count, SUM(actual_amount) as total_sales FROM orders WHERE order_date BETWEEN ? AND ?");
    $rangeStmt->bind_param("ss", $start_date, $end_date);
    $rangeStmt->execute();
    $rangeStats = $rangeStmt->get_result()->fetch_assoc();
    $rangeStmt->close();
}

$campaignText = '';
if (isset($_POST['generate_campaign'])) {
    $sales = isset($todayStats['total_sales']) ? $todayStats['total_sales'] : 0;
    $weather = isset($_POST['weather']) ? $_POST['weather'] : '晴朗';
    $prompt = "你是奶茶店营销专家。今日营业额{$sales}元，天气{$weather}。请生成一条40字以内的朋友圈促销文案，要吸引人到店消费，语气活泼，可含emoji。";
    $campaignText = callAI($prompt);
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>营业额统计 - 茶芬</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-logo"><h2>茶芬</h2><p>会员管理系统</p></div>
        <ul class="sidebar-nav">
            <li><a href="index.php"><span class="icon">📋</span>会员列表</a></li>
            <li><a href="add_member.php"><span class="icon">➕</span>添加会员</a></li>
            <li><a href="order.php"><span class="icon">🧾</span>收银下单</a></li>
            <li><a href="sales_report.php" class="active"><span class="icon">📈</span>营业统计</a></li>
            <li><a href="ai_predict.php"><span class="icon">🤖</span>AI 预测</a></li>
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
            <h2 style="color:#1565c0;">📈 营业额统计</h2>

            <h3>📅 今日概览 (<?= $today ?>)</h3>
            <div class="stats-row">
                <div class="stats-card">
                    <div class="stats-number">¥<?= number_format((float)(isset($todayStats['total_sales']) ? $todayStats['total_sales'] : 0), 2) ?></div>
                    <div class="stats-label">今日营业额</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?= isset($todayStats['order_count']) ? $todayStats['order_count'] : 0 ?></div>
                    <div class="stats-label">今日订单数</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?= isset($todayStats['total_points']) ? $todayStats['total_points'] : 0 ?></div>
                    <div class="stats-label">今日发放积分</div>
                </div>
            </div>

            <!-- AI 营销文案 -->
            <div style="background:#f0f7ff; padding:20px; border-radius:15px; margin-bottom:25px;">
                <h4>✨ AI 智能营销文案</h4>
                <form method="post">
                    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                        <label>今日天气：</label>
                        <select name="weather">
                            <option>晴朗</option><option>多云</option><option>小雨</option><option>炎热</option>
                        </select>
                        <button type="submit" name="generate_campaign" class="btn btn-info">🎯 生成文案</button>
                    </div>
                </form>
                <?php if ($campaignText): ?>
                    <div style="background:white; padding:15px; border-radius:10px; margin-top:15px; white-space:pre-line; position:relative;">
                        <?= htmlspecialchars($campaignText) ?>
                        <button onclick="copyText(this)" class="btn btn-sm" style="margin-top:8px;">📋 一键复制</button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 按日期查询 -->
            <div style="background:#f8faff; padding:20px; border-radius:15px; margin-bottom:20px;">
                <h4>🔍 按日期查看订单</h4>
                <form method="get" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                    <input type="date" name="date" value="<?= htmlspecialchars($date) ?>">
                    <button type="submit" class="btn btn-info btn-sm">查询</button>
                </form>
                <div style="margin-top:15px;">
                    <strong><?= $date ?></strong> 共有 <strong><?= count($orders) ?></strong> 笔订单，
                    营业额：<strong>¥<?= number_format((float)array_sum(array_column($orders, 'actual_amount')), 2) ?></strong>
                </div>
            </div>

            <!-- 日期范围统计 -->
            <div style="background:#f8faff; padding:20px; border-radius:15px; margin-bottom:20px;">
                <h4>📊 日期范围统计</h4>
                <form method="get" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
                    <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
                    <span>至</span>
                    <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
                    <button type="submit" class="btn btn-info btn-sm">统计</button>
                </form>
                <?php if ($rangeStats): ?>
                    <div style="margin-top:15px;">
                        <strong><?= $start_date ?> ~ <?= $end_date ?></strong>：
                        订单数 <strong><?= isset($rangeStats['order_count']) ? $rangeStats['order_count'] : 0 ?></strong>，
                        营业额 <strong>¥<?= number_format((float)(isset($rangeStats['total_sales']) ? $rangeStats['total_sales'] : 0), 2) ?></strong>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 订单明细 -->
            <h3>🧾 <?= $date ?> 订单明细</h3>
            <?php if (empty($orders)): ?>
                <p style="color:#888; text-align:center; padding:30px;">暂无订单</p>
            <?php else: foreach($orders as $order): ?>
                <div style="background:white; padding:15px; border-radius:12px; margin-bottom:15px; box-shadow:0 2px 10px rgba(0,0,0,0.05);">
                    <div style="display:flex; justify-content:space-between;">
                        <strong>订单 #<?= $order['id'] ?></strong>
                        <span style="font-weight:bold; color:#1565c0;">¥<?= number_format((float)$order['actual_amount'], 2) ?></span>
                    </div>
                    <div style="font-size:0.9em; margin:8px 0;">
                        支付：<?= htmlspecialchars($order['payment_method']) ?> | 
                        会员：<?= $order['member_name'] ? htmlspecialchars($order['member_name']) : '非会员' ?>
                        <?= $order['points_earned'] > 0 ? " | 积分+{$order['points_earned']}" : '' ?>
                        <?= $order['discount'] > 0 ? " | 优惠 ¥{$order['discount']}" : '' ?>
                    </div>
                    <div style="background:#f4f7fb; padding:10px; border-radius:8px;">
                        <?php foreach($order['items'] as $item): ?>
                            <span style="margin-right:12px;"><?= htmlspecialchars($item['product_name']) ?> ×<?= $item['quantity'] ?> (¥<?= $item['subtotal'] ?>)</span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>

<script>
function copyText(btn) {
    var text = btn.parentElement.innerText.replace('📋 一键复制', '').trim();
    navigator.clipboard.writeText(text).then(function() {
        btn.textContent = '✅ 已复制';
        setTimeout(function() { btn.textContent = '📋 一键复制'; }, 2000);
    });
}
</script>
</body>
</html>
<?php $conn->close(); ?>