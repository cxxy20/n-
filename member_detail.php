<?php
require_once 'config.php';
require_once 'check_login.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}
$memberId = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM members WHERE id = ?");
$stmt->bind_param("i", $memberId);
$stmt->execute();
$memberResult = $stmt->get_result();
$member = $memberResult->fetch_assoc();
$stmt->close();

if (!$member) {
    header("Location: index.php");
    exit();
}

$message = '';
$messageType = '';

// 处理积分变动
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_points') {
    $changeAmount = intval(isset($_POST['change_amount']) ? $_POST['change_amount'] : 0);
    $reason = isset($_POST['reason']) ? trim($_POST['reason']) : '';
    
    if ($changeAmount == 0) {
        $message = '积分变动不能为0！';
        $messageType = 'error';
    } elseif (empty($reason)) {
        $message = '请填写变动原因！';
        $messageType = 'error';
    } else {
        $newPoints = $member['points'] + $changeAmount;
        if ($newPoints < 0) {
            $newPoints = 0;
            $changeAmount = -$member['points'];
        }
        
        $newLevel = '普通会员';
        if ($newPoints >= 500) $newLevel = '钻石会员';
        elseif ($newPoints >= 300) $newLevel = '金卡会员';
        elseif ($newPoints >= 150) $newLevel = '银卡会员';
        
        $conn->begin_transaction();
        try {
            $updateStmt = $conn->prepare("UPDATE members SET points = ?, level = ? WHERE id = ?");
            $updateStmt->bind_param("isi", $newPoints, $newLevel, $memberId);
            $updateStmt->execute();
            $updateStmt->close();
            
            $logStmt = $conn->prepare("INSERT INTO points_log (member_id, change_amount, reason) VALUES (?, ?, ?)");
            $logStmt->bind_param("iis", $memberId, $changeAmount, $reason);
            $logStmt->execute();
            $logStmt->close();
            
            $conn->commit();
            $message = '积分更新成功！当前积分：' . $newPoints;
            $messageType = 'success';
            
            // 刷新
            $stmt = $conn->prepare("SELECT * FROM members WHERE id = ?");
            $stmt->bind_param("i", $memberId);
            $stmt->execute();
            $memberResult = $stmt->get_result();
            $member = $memberResult->fetch_assoc();
            $stmt->close();
        } catch (Exception $e) {
            $conn->rollback();
            $message = '操作失败：' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// 处理充值
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'recharge') {
    $rechargeAmount = floatval(isset($_POST['recharge_amount']) ? $_POST['recharge_amount'] : 0);
    if ($rechargeAmount <= 0) {
        $message = '充值金额必须大于0！';
        $messageType = 'error';
    } else {
        $conn->begin_transaction();
        try {
            $upd = $conn->prepare("UPDATE members SET balance = balance + ? WHERE id = ?");
            $upd->bind_param("di", $rechargeAmount, $memberId);
            $upd->execute();
            $upd->close();

            $log = $conn->prepare("INSERT INTO balance_log (member_id, change_amount, reason) VALUES (?, ?, '充值')");
            $log->bind_param("id", $memberId, $rechargeAmount);
            $log->execute();
            $log->close();

            $conn->commit();
            $message = "充值成功！金额 ¥" . number_format($rechargeAmount, 2);
            $messageType = 'success';

            $stmt = $conn->prepare("SELECT * FROM members WHERE id = ?");
            $stmt->bind_param("i", $memberId);
            $stmt->execute();
            $memberResult = $stmt->get_result();
            $member = $memberResult->fetch_assoc();
            $stmt->close();
        } catch (Exception $e) {
            $conn->rollback();
            $message = '充值失败：' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// 积分历史
$historyStmt = $conn->prepare("SELECT * FROM points_log WHERE member_id = ? ORDER BY created_at DESC LIMIT 20");
$historyStmt->bind_param("i", $memberId);
$historyStmt->execute();
$historyResult = $historyStmt->get_result();

// 余额历史
$balStmt = $conn->prepare("SELECT * FROM balance_log WHERE member_id = ? ORDER BY created_at DESC LIMIT 20");
$balStmt->bind_param("i", $memberId);
$balStmt->execute();
$balanceLog = $balStmt->get_result();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>会员详情 - <?= htmlspecialchars($member['name']) ?></title>
    <link rel="stylesheet" href="style.css">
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
            <?php if ($message): ?>
                <div style="padding:15px; border-radius:10px; margin-bottom:20px; background:<?= $messageType=='success'?'#e8f5e9':'#ffebee' ?>; color:<?= $messageType=='success'?'#2e7d32':'#c62828' ?>;"><?= $message ?></div>
            <?php endif; ?>

            <div style="background:#f8faff; padding:25px; border-radius:15px; display:flex; justify-content:space-between; flex-wrap:wrap; gap:20px; margin-bottom:20px;">
                <div>
                    <h2><?= htmlspecialchars($member['name']) ?></h2>
                    <p>📱 <?= htmlspecialchars($member['phone']) ?></p>
                    <p>📅 加入日期：<?= $member['join_date'] ?></p>
                    <?php if ($member['birthday']): ?><p>🎂 生日：<?= $member['birthday'] ?></p><?php endif; ?>
                </div>
                <div style="display:flex; gap:30px;">
                    <div style="text-align:center;">
                        <div style="font-size:2.5em; font-weight:bold; color:#1565c0;"><?= $member['points'] ?></div>
                        <div>积分</div>
                        <span class="level-badge <?= getLevelClass($member['level']) ?>"><?= $member['level'] ?></span>
                    </div>
                    <div style="text-align:center;">
                        <div style="font-size:2.5em; font-weight:bold; color:#2e7d32;">¥<?= number_format((float)$member['balance'], 2) ?></div>
                        <div>余额</div>
                    </div>
                </div>
            </div>
            <?php if ($member['remarks']): ?>
                <div style="padding:12px; border-left:4px solid #1565c0; background:white; margin-bottom:20px; border-radius:8px;"><strong>备注：</strong><?= htmlspecialchars($member['remarks']) ?></div>
            <?php endif; ?>

            <!-- 充值 -->
            <div style="background:white; padding:20px; border-radius:15px; margin-bottom:20px;">
                <h3>💰 会员卡充值</h3>
                <form method="post">
                    <input type="hidden" name="action" value="recharge">
                    <div style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                        <div class="form-group" style="flex:1; min-width:150px;">
                            <label>充值金额 (元)</label>
                            <input type="number" name="recharge_amount" step="0.01" min="0.01" required>
                        </div>
                        <button type="submit" class="btn btn-success">确认充值</button>
                    </div>
                </form>
            </div>

            <!-- 积分变动 -->
            <div style="background:white; padding:20px; border-radius:15px; margin-bottom:20px;">
                <h3>💳 积分变动</h3>
                <form method="post">
                    <input type="hidden" name="action" value="update_points">
                    <div style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
                        <div class="form-group" style="flex:1; min-width:120px;"><label>积分变动 (±)</label><input type="number" name="change_amount" required></div>
                        <div class="form-group" style="flex:2; min-width:200px;"><label>变动原因</label><input type="text" name="reason" required></div>
                        <button type="submit" class="btn btn-primary">确认变动</button>
                    </div>
                </form>
            </div>

            <!-- 余额记录 -->
            <h3>💵 余额变动记录</h3>
            <div class="table-container" style="margin-bottom:20px;">
                <?php if ($balanceLog && $balanceLog->num_rows > 0): ?>
                <table>
                    <thead><tr><th>时间</th><th>金额</th><th>原因</th></tr></thead>
                    <tbody>
                        <?php while($log = $balanceLog->fetch_assoc()): ?>
                        <tr>
                            <td><?= date('Y-m-d H:i', strtotime($log['created_at'])) ?></td>
                            <td class="<?= $log['change_amount']>=0?'positive':'negative' ?>"><?= $log['change_amount']>=0?'+'.number_format($log['change_amount'],2):number_format($log['change_amount'],2) ?></td>
                            <td><?= htmlspecialchars($log['reason']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <p style="color:#888;">暂无余额变动</p>
                <?php endif; ?>
            </div>

            <!-- 积分记录 -->
            <h3>📜 积分变动记录</h3>
            <div class="table-container">
                <?php if ($historyResult && $historyResult->num_rows > 0): ?>
                <table>
                    <thead><tr><th>时间</th><th>变动积分</th><th>原因</th></tr></thead>
                    <tbody>
                        <?php while($log = $historyResult->fetch_assoc()): ?>
                        <tr>
                            <td><?= date('Y-m-d H:i', strtotime($log['created_at'])) ?></td>
                            <td class="<?= $log['change_amount']>=0?'positive':'negative' ?>"><?= $log['change_amount']>=0?'+'.$log['change_amount']:$log['change_amount'] ?></td>
                            <td><?= htmlspecialchars($log['reason']) ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <p style="color:#888;">暂无积分变动记录</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
<?php
if (isset($historyStmt)) $historyStmt->close();
if (isset($balStmt)) $balStmt->close();
if (isset($conn)) $conn->close();
?>