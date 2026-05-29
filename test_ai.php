<?php
require_once 'config.php';
require_once 'ai_helper.php';

$result = callAI('请回复“测试成功”四个字');
echo '<pre>';
var_dump($result);
echo '</pre>';
?>