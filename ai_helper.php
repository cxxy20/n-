<?php
/**
 * AI 助手工具类
 * 支持智谱AI (GLM-4-Flash) 单 Key 调用
 * 未配置 Key 时自动返回模拟数据
 * 兼容 PHP 5.x 及以上所有版本
 */

// ========== 配置区 ==========
define('AI_API_KEY', '71233b046ee346ecaaa3d3e6a7f34d63.1VmQ8vEMNyWjn9dr');   // 替换为你的 Key
define('AI_ENABLED', true);                  // 改为 true 启用真实 AI
// ============================

/**
 * 调用大模型
 * @param string $prompt 提示词
 * @return string AI 回复内容
 */
function callAI($prompt) {
    if (!AI_ENABLED || empty(AI_API_KEY)) {
        return mockAI($prompt);
    }

    $url = 'https://open.bigmodel.cn/api/paas/v4/chat/completions';
    $model = 'glm-4-flash';

    $postData = json_encode(array(
        'model' => $model,
        'messages' => array(
            array('role' => 'user', 'content' => $prompt)
        ),
        'stream' => false
    ));

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

    // 关键：设置 Authorization 头部
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Authorization: Bearer ' . AI_API_KEY,
        'Content-Type: application/json'
    ));

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // 如果 HTTP 状态码不是 200，返回模拟数据
    if ($httpCode != 200) {
        return mockAI($prompt);
    }

    $result = json_decode($response, true);
    if (isset($result['choices'][0]['message']['content'])) {
        return $result['choices'][0]['message']['content'];
    }
    return mockAI($prompt);
}

/**
 * 模拟 AI 返回（当未配置真实 API 时使用）
 * 也完全兼容 PHP 5.x
 */
function mockAI($prompt) {
    // 判断 prompt 中是否包含关键词
    if (strpos($prompt, '库存') !== false) {
        return "【AI 库存预警报告】\n根据近期销售数据分析，以下商品需重点关注：\n1. 珍珠奶茶：预计未来3天销量24杯，库存50杯，库存充足。\n2. 芒果冰沙：预计未来3天销量18杯，库存9杯，库存不足，建议立即补货至少15杯。\n3. 芝士奶盖茶：销量稳定，库存安全。\n请根据以上建议调整进货计划。（当前为模拟AI演示数据）";
    }
    if (strpos($prompt, '营销') !== false || strpos($prompt, '文案') !== false) {
        return "炎炎夏日，来一杯冰爽芒果冰沙吧！\n即日起第二杯半价，会员还可享双倍积分~\n约上闺蜜，一起清凉一夏！#茶芬 #夏日限定";
    }
    return "这是 AI 模拟返回的数据。";
}
?>