<?php
require_once 'config.php';
require_once 'check_login.php';

// 今日营业额
$todayStats = array('order_count' => 0, 'total_sales' => 0);
$today = date('Y-m-d');
$stmtToday = $conn->prepare("SELECT COUNT(*) as order_count, SUM(actual_amount) as total_sales FROM orders WHERE order_date = ?");
$stmtToday->bind_param("s", $today);
$stmtToday->execute();
$todayResult = $stmtToday->get_result();
if ($todayResult && $row = $todayResult->fetch_assoc()) {
    $todayStats = $row;
}
$stmtToday->close();

// 会员列表（含余额）
$sql = "SELECT * FROM members ORDER BY points DESC";
$result = $conn->query($sql);

// 积分排行
$rankSql = "SELECT name, points, level FROM members ORDER BY points DESC LIMIT 5";
$rankResult = $conn->query($rankSql);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>会员列表 - 茶芬</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-logo"><h2>🧋 茶芬</h2><p>会员管理系统</p></div>
        <ul class="sidebar-nav">
            <li><a href="index.php" class="active"><span class="icon">📋</span> 会员列表</a></li>
            <li><a href="add_member.php"><span class="icon">➕</span> 添加会员</a></li>
            <li><a href="order.php"><span class="icon">🧾</span> 收银下单</a></li>
            <li><a href="sales_report.php"><span class="icon">📈</span> 营业统计</a></li>
            <li><a href="ai_predict.php"><span class="icon">🤖</span> AI 预测</a></li>
            <li><a href="stock_manage.php"><span class="icon">📦</span> 库存管理</a></li>
        </ul>
        <div class="sidebar-footer">
            <div class="admin-info">👤 <?= htmlspecialchars($current_admin_realname) ?></div>
            <a href="logout.php" class="logout-link" onclick="return confirm('确定退出登录吗？')">🚪 退出登录</a>
        </div>
    </div>

    <div class="main-content">
        <div class="content-card">
            <div class="stats-row">
                <div class="stats-card">
                    <div class="stats-number">¥<?= number_format((float)$todayStats['total_sales'], 2) ?></div>
                    <div class="stats-label">今日营业额</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?= (int)$todayStats['order_count'] ?></div>
                    <div class="stats-label">今日订单数</div>
                </div>
                <div class="stats-card">
                    <div class="stats-number"><?= $result ? $result->num_rows : 0 ?></div>
                    <div class="stats-label">会员总数</div>
                </div>
            </div>

            <div style="background: #f8faff; border-radius: 15px; padding: 20px; margin-bottom: 20px;">
                <h3 style="color: #0d47a1;">🏆 积分排行榜 TOP5</h3>
                <?php if ($rankResult && $rankResult->num_rows > 0): ?>
                    <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                        <?php $rank = 1; $medals = array('🥇','🥈','🥉','4️⃣','5️⃣');
                        while($row = $rankResult->fetch_assoc()): ?>
                            <div style="background:white; padding:12px 18px; border-radius:12px; box-shadow:0 3px 10px rgba(0,0,0,0.05); display:flex; align-items:center; gap:8px;">
                                <span style="font-size:1.5em;"><?= $medals[$rank-1] ?></span>
                                <div>
                                    <strong><?= htmlspecialchars($row['name']) ?></strong><br>
                                    <span class="points"><?= $row['points'] ?> 积分</span>
                                    <span class="level-badge <?= getLevelClass($row['level']) ?>" style="margin-left:5px;"><?= $row['level'] ?></span>
                                </div>
                            </div>
                        <?php $rank++; endwhile; ?>
                    </div>
                <?php else: ?>
                    <p style="color:#888;">暂无会员数据</p>
                <?php endif; ?>
            </div>

            <h3 style="color: #333; margin-bottom: 15px;">📊 全部会员 (共 <?= $result ? $result->num_rows : 0 ?> 人)</h3>
            <div class="table-container">
                <?php if ($result && $result->num_rows > 0): ?>
                <table>
                    <thead><tr><th>ID</th><th>姓名</th><th>手机号</th><th>积分</th><th>余额</th><th>等级</th><th>加入日期</th><th>操作</th></tr></thead>
                    <tbody>
                        <?php while($member = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $member['id'] ?></td>
                            <td><strong><?= htmlspecialchars($member['name']) ?></strong></td>
                            <td><?= htmlspecialchars($member['phone']) ?></td>
                            <td><span class="points"><?= $member['points'] ?></span></td>
                            <td style="color:#2e7d32; font-weight:bold;">¥<?= number_format((float)$member['balance'], 2) ?></td>
                            <td><span class="level-badge <?= getLevelClass($member['level']) ?>"><?= $member['level'] ?></span></td>
                            <td><?= $member['join_date'] ?></td>
                            <td>
                                <a href="member_detail.php?id=<?= $member['id'] ?>" class="btn btn-info btn-sm">详情</a>
                                <a href="edit_member.php?id=<?= $member['id'] ?>" class="btn btn-warning btn-sm">编辑</a>
                                <a href="delete_member.php?id=<?= $member['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('确定删除？')">删除</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <p style="text-align:center; color:#888; padding:40px;">暂无会员</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
<?php if (isset($conn)) $conn->close(); ?>