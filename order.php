<?php
require_once 'config.php';
require_once 'check_login.php';

$products = $conn->query("SELECT * FROM products ORDER BY category, name");
$members = $conn->query("SELECT id, name, phone, points, level, balance FROM members ORDER BY name");

$selectedMemberId = isset($_GET['member_id']) ? intval($_GET['member_id']) : 0;
$selectedMember = null;
if ($selectedMemberId > 0) {
    $stmt = $conn->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->bind_param("i", $selectedMemberId);
    $stmt->execute();
    $selectedMember = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
    $member_id = (isset($_POST['member_id']) && $_POST['member_id'] !== '') ? intval($_POST['member_id']) : null;
    $payment_method = isset($_POST['payment_method']) ? $_POST['payment_method'] : '微信';
    $item_names = isset($_POST['item_name']) ? $_POST['item_name'] : array();
    $item_quantities = isset($_POST['item_quantity']) ? $_POST['item_quantity'] : array();
    $item_prices = isset($_POST['item_price']) ? $_POST['item_price'] : array();

    if (empty($item_names)) {
        $message = '请至少选择一个商品！';
        $messageType = 'error';
    } else {
        // 重新查询会员（确保余额最新）
        $selectedMember = null;
        if ($member_id) {
            $memStmt = $conn->prepare("SELECT * FROM members WHERE id = ?");
            $memStmt->bind_param("i", $member_id);
            $memStmt->execute();
            $selectedMember = $memStmt->get_result()->fetch_assoc();
            $memStmt->close();
        }

        // 计算总价
        $total_amount = 0;
        $order_items = array();
        for ($i = 0; $i < count($item_names); $i++) {
            $qty = max(1, intval($item_quantities[$i]));
            $price = floatval($item_prices[$i]);
            $subtotal = $price * $qty;
            $total_amount += $subtotal;
            $order_items[] = array(
                'name' => $item_names[$i],
                'price' => $price,
                'quantity' => $qty,
                'subtotal' => $subtotal
            );
        }

        // 会员折扣
        $discount = 0;
        $level_discount_rate = 1;
        if ($member_id && $selectedMember) {
            switch ($selectedMember['level']) {
                case '银卡会员': $level_discount_rate = 0.95; break;
                case '金卡会员': $level_discount_rate = 0.90; break;
                case '钻石会员': $level_discount_rate = 0.85; break;
            }
            $discount = round($total_amount * (1 - $level_discount_rate), 2);
        }
        $actual_amount = $total_amount - $discount;

        // 余额抵扣
        $paid_by_balance = 0;
        $need_cash = $actual_amount;
        if ($payment_method === '会员卡' && $selectedMember) {
            $balance = (float)$selectedMember['balance'];
            if ($balance >= $actual_amount) {
                $paid_by_balance = $actual_amount;
                $need_cash = 0;
            } else {
                $paid_by_balance = $balance;
                $need_cash = round($actual_amount - $balance, 2);
            }
        }

        $points_earned = intval($actual_amount);

        $conn->begin_transaction();
        try {
            $order_date = date('Y-m-d');
            $stmt = $conn->prepare("INSERT INTO orders (member_id, total_amount, discount, actual_amount, payment_method, points_earned, order_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("idddsis", $member_id, $total_amount, $discount, $actual_amount, $payment_method, $points_earned, $order_date);
            $stmt->execute();
            $order_id = $conn->insert_id;
            $stmt->close();

            $itemStmt = $conn->prepare("INSERT INTO order_items (order_id, product_name, unit_price, quantity, subtotal) VALUES (?, ?, ?, ?, ?)");
            foreach ($order_items as $item) {
                $itemStmt->bind_param("isdid", $order_id, $item['name'], $item['price'], $item['quantity'], $item['subtotal']);
                $itemStmt->execute();
            }
            $itemStmt->close();

            if ($member_id) {
                // 增加积分
                $updateStmt = $conn->prepare("UPDATE members SET points = points + ? WHERE id = ?");
                $updateStmt->bind_param("ii", $points_earned, $member_id);
                $updateStmt->execute();
                $updateStmt->close();

                // 更新等级
                $memberData = $conn->query("SELECT points FROM members WHERE id = $member_id")->fetch_assoc();
                $newPoints = $memberData['points'];
                $newLevel = '普通会员';
                if ($newPoints >= 500) $newLevel = '钻石会员';
                elseif ($newPoints >= 300) $newLevel = '金卡会员';
                elseif ($newPoints >= 150) $newLevel = '银卡会员';
                $conn->query("UPDATE members SET level = '$newLevel' WHERE id = $member_id");

                // 积分记录
                $logStmt = $conn->prepare("INSERT INTO points_log (member_id, change_amount, reason) VALUES (?, ?, '消费赠送积分')");
                $logStmt->bind_param("ii", $member_id, $points_earned);
                $logStmt->execute();
                $logStmt->close();

                // 余额抵扣
                if ($paid_by_balance > 0) {
                    $updBal = $conn->prepare("UPDATE members SET balance = balance - ? WHERE id = ?");
                    $updBal->bind_param("di", $paid_by_balance, $member_id);
                    $updBal->execute();
                    $updBal->close();

                    $negAmount = -$paid_by_balance;
                    $balLog = $conn->prepare("INSERT INTO balance_log (member_id, change_amount, reason) VALUES (?, ?, '消费抵扣')");
                    $balLog->bind_param("id", $member_id, $negAmount);
                    $balLog->execute();
                    $balLog->close();
                }
            }

            $conn->commit();
            $msg = "下单成功！订单号：{$order_id}，应付 ¥{$actual_amount}";
            if ($payment_method === '会员卡' && $selectedMember) {
                $msg .= "，余额支付 ¥{$paid_by_balance}";
                if ($need_cash > 0) {
                    $msg .= "，还需现金 ¥{$need_cash}";
                }
            }
            $msg .= ($member_id ? "，积分+{$points_earned}" : "");
            $message = $msg;
            $messageType = 'success';
        } catch (Exception $e) {
            $conn->rollback();
            $message = '下单失败：' . $e->getMessage();
            $messageType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>收银下单 - 茶芬</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="sidebar">
        <div class="sidebar-logo"><h2>茶芬</h2><p>会员管理系统</p></div>
        <ul class="sidebar-nav">
            <li><a href="index.php"><span class="icon">📋</span>会员列表</a></li>
            <li><a href="add_member.php"><span class="icon">➕</span>添加会员</a></li>
            <li><a href="order.php" class="active"><span class="icon">🧾</span>收银下单</a></li>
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
        <a href="index.php" class="back-link">← 返回首页</a>
        <div class="content-card">
            <h2 style="color:#1565c0;">🧾 收银下单</h2>
            <?php if ($message): ?>
                <div style="padding:15px; border-radius:10px; margin:20px 0; background:<?= $messageType=='success'?'#e8f5e9':'#ffebee' ?>; color:<?= $messageType=='success'?'#2e7d32':'#c62828' ?>;"><?= $message ?></div>
            <?php endif; ?>

            <form method="post" id="orderForm">
                <input type="hidden" name="action" value="checkout">
                <div class="form-group">
                    <label>会员选择（可选）</label>
                    <select name="member_id" id="memberSelect" onchange="updateMemberInfo(this.value)" style="width:100%;">
                        <option value="">-- 非会员消费 --</option>
                        <?php $members->data_seek(0); while($m = $members->fetch_assoc()): ?>
                        <option value="<?= $m['id'] ?>" <?= $selectedMemberId == $m['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['name']) ?> (<?= $m['phone'] ?>) - 积分<?= $m['points'] ?> 余额¥<?= $m['balance'] ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <div id="memberInfo" style="margin-top:8px;">
                        <?php if ($selectedMember): ?>
                        等级：<span class="level-badge <?= getLevelClass($selectedMember['level']) ?>"><?= $selectedMember['level'] ?></span>，
                        积分：<?= $selectedMember['points'] ?>，
                        余额：¥<?= number_format((float)$selectedMember['balance'], 2) ?>，
                        折扣：<?php $r = array('普通会员'=>1,'银卡会员'=>0.95,'金卡会员'=>0.9,'钻石会员'=>0.85); echo ($r[$selectedMember['level']]*100).'%'; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="form-group">
                    <label>支付方式</label>
                    <select name="payment_method" required>
                        <option value="微信">微信</option>
                        <option value="支付宝">支付宝</option>
                        <option value="现金">现金</option>
                        <option value="会员卡">会员卡</option>
                    </select>
                </div>

                <h3>📋 选择商品</h3>
                <div class="product-grid">
                    <?php $products->data_seek(0); while($p = $products->fetch_assoc()): ?>
                    <div class="product-card" data-id="<?= $p['id'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>" data-price="<?= $p['price'] ?>" onclick="toggleProduct(this)">
                        <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                        <div style="color:#1565c0; font-weight:bold;">¥<?= number_format((float)$p['price'],2) ?></div>
                        <div style="font-size:0.8em;"><?= $p['category'] ?></div>
                    </div>
                    <?php endwhile; ?>
                </div>

                <div id="cartContainer" style="margin-top:20px;">
                    <h3>🛒 购物车</h3>
                    <div id="cartItems"></div>
                    <div style="font-size:1.4em; font-weight:bold; text-align:right;">
                        合计：¥<span id="cartTotal">0.00</span>
                        <br><small style="color:#888;" id="discountInfo"></small>
                    </div>
                </div>
                <div style="text-align:center; margin-top:20px;">
                    <button type="submit" class="btn btn-success" style="font-size:1.1em;">✅ 确认下单</button>
                </div>
            </form>
        </div>
    </div>

<script>
let cart = {};
function toggleProduct(card) {
    const id = card.dataset.id, name = card.dataset.name, price = parseFloat(card.dataset.price);
    if (cart[id]) { delete cart[id]; card.classList.remove('selected'); }
    else { cart[id] = { name, price, quantity: 1 }; card.classList.add('selected'); }
    renderCart();
}
function renderCart() {
    let html = '', total = 0;
    for (let id in cart) {
        const item = cart[id], subtotal = item.price * item.quantity;
        total += subtotal;
        html += '<div style="display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid #eee;">'+
            '<span>'+item.name+'</span>'+
            '<span>¥'+item.price.toFixed(2)+' x <input type="number" min="1" value="'+item.quantity+'" onchange="updateQuantity(\''+id+'\', this.value)" style="width:60px;"></span>'+
            '<span>¥'+subtotal.toFixed(2)+'</span>'+
            '<input type="hidden" name="item_name[]" value="'+item.name+'">'+
            '<input type="hidden" name="item_price[]" value="'+item.price+'">'+
            '<input type="hidden" name="item_quantity[]" value="'+item.quantity+'">'+
        '</div>';
    }
    document.getElementById('cartItems').innerHTML = html || '<p style="color:#888;">未选择商品</p>';
    document.getElementById('cartTotal').textContent = total.toFixed(2);

    let discount = 0;
    const memberSelect = document.getElementById('memberSelect');
    if (memberSelect.value && total>0) {
        const info = document.getElementById('memberInfo').textContent || '';
        let rate = 1;
        if (info.indexOf('银卡') >= 0) rate = 0.95;
        else if (info.indexOf('金卡') >= 0) rate = 0.9;
        else if (info.indexOf('钻石') >= 0) rate = 0.85;
        discount = total * (1 - rate);
        document.getElementById('discountInfo').textContent = '会员折扣：-¥'+discount.toFixed(2)+'，实收：¥'+(total - discount).toFixed(2);
    } else {
        document.getElementById('discountInfo').textContent = '';
    }
}
function updateQuantity(id, qty) { qty = parseInt(qty) || 1; if(qty<1) qty=1; cart[id].quantity = qty; renderCart(); }
function updateMemberInfo(memberId) { window.location.href = 'order.php?member_id=' + memberId; }
</script>
</body>
</html>
<?php $conn->close(); ?>