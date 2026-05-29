-- phpMyAdmin SQL Dump
-- version 4.8.3
-- https://www.phpmyadmin.net/
--
-- 主机： 127.0.0.1
-- 生成日期： 2026-05-20 14:54:46
-- 服务器版本： 10.1.36-MariaDB
-- PHP 版本： 7.2.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 数据库： `milk_tea_shop`
--

-- --------------------------------------------------------

--
-- 表的结构 `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `realname` varchar(50) NOT NULL DEFAULT '管理员',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 转存表中的数据 `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `realname`, `created_at`) VALUES
(1, 'admin', '123456', '系统管理员', '2026-05-19 10:50:51');

-- --------------------------------------------------------

--
-- 表的结构 `balance_log`
--

CREATE TABLE `balance_log` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `change_amount` decimal(10,2) NOT NULL COMMENT '正数充值，负数消费',
  `reason` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 转存表中的数据 `balance_log`
--

INSERT INTO `balance_log` (`id`, `member_id`, `change_amount`, `reason`, `created_at`) VALUES
(1, 1, '200.00', '充值', '2026-05-20 11:52:06'),
(2, 1, '-25.65', '消费抵扣', '2026-05-20 11:52:16');

-- --------------------------------------------------------

--
-- 表的结构 `members`
--

CREATE TABLE `members` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL COMMENT '姓名',
  `phone` varchar(20) NOT NULL COMMENT '手机号',
  `points` int(11) NOT NULL DEFAULT '0' COMMENT '积分',
  `balance` decimal(10,2) NOT NULL DEFAULT '0.00',
  `level` enum('普通会员','银卡会员','金卡会员','钻石会员') NOT NULL DEFAULT '普通会员' COMMENT '会员等级',
  `join_date` date NOT NULL COMMENT '加入日期',
  `birthday` date DEFAULT NULL COMMENT '生日',
  `remarks` text COMMENT '备注',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='会员信息表';

--
-- 转存表中的数据 `members`
--

INSERT INTO `members` (`id`, `name`, `phone`, `points`, `balance`, `level`, `join_date`, `birthday`, `remarks`, `created_at`, `updated_at`) VALUES
(1, '蒲建耀', '13800138001', 261, '174.35', '银卡会员', '2023-01-15', '1995-03-20', '喜欢喝珍珠奶茶', '2026-05-15 11:32:25', '2026-05-20 11:52:16'),
(3, '王涛', '13700137003', 50, '0.00', '普通会员', '2024-02-01', '2000-12-05', '', '2026-05-15 11:32:25', '2026-05-19 11:30:53'),
(4, '曹翔宇', '18274950677', 131, '0.00', '普通会员', '2026-05-15', '2026-05-07', '', '2026-05-15 11:38:52', '2026-05-15 12:21:47');

-- --------------------------------------------------------

--
-- 表的结构 `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `actual_amount` decimal(10,2) NOT NULL,
  `payment_method` enum('现金','微信','支付宝','会员卡') NOT NULL DEFAULT '微信',
  `points_earned` int(11) NOT NULL DEFAULT '0',
  `order_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 转存表中的数据 `orders`
--

INSERT INTO `orders` (`id`, `member_id`, `total_amount`, `discount`, `actual_amount`, `payment_method`, `points_earned`, `order_date`, `created_at`) VALUES
(1, NULL, '13.00', '0.00', '13.00', '微信', 13, '2026-05-15', '2026-05-15 11:50:20'),
(2, 4, '31.00', '0.00', '31.00', '支付宝', 31, '2026-05-15', '2026-05-15 12:21:47'),
(3, NULL, '98.00', '0.00', '98.00', '微信', 98, '2026-05-15', '2026-05-15 12:46:25'),
(4, 1, '25.00', '2.50', '22.50', '现金', 22, '2026-05-15', '2026-05-15 12:46:35'),
(5, 1, '34.00', '1.70', '32.30', '微信', 32, '2026-05-19', '2026-05-19 11:30:09'),
(6, 1, '34.00', '1.70', '32.30', '微信', 32, '2026-05-19', '2026-05-19 11:30:34'),
(7, NULL, '34.00', '0.00', '34.00', '微信', 34, '2026-05-19', '2026-05-19 11:33:09'),
(8, 1, '27.00', '1.35', '25.65', '会员卡', 25, '2026-05-20', '2026-05-20 11:52:16');

-- --------------------------------------------------------

--
-- 表的结构 `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_name` varchar(50) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 转存表中的数据 `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_name`, `unit_price`, `quantity`, `subtotal`) VALUES
(1, 1, '椰果奶茶', '13.00', 1, '13.00'),
(2, 2, '芝士奶盖茶', '18.00', 1, '18.00'),
(3, 2, '椰果奶茶', '13.00', 1, '13.00'),
(4, 3, '经典珍珠奶茶', '12.00', 1, '12.00'),
(5, 3, '红豆布丁奶茶', '14.00', 1, '14.00'),
(6, 3, '芒果冰沙', '16.00', 1, '16.00'),
(7, 3, '柠檬绿茶', '10.00', 1, '10.00'),
(8, 3, '芝士奶盖茶', '18.00', 1, '18.00'),
(9, 3, '椰果奶茶', '13.00', 1, '13.00'),
(10, 3, '百香果双响炮', '15.00', 1, '15.00'),
(11, 4, '经典珍珠奶茶', '12.00', 1, '12.00'),
(12, 4, '椰果奶茶', '13.00', 1, '13.00'),
(13, 5, '芒果冰沙', '16.00', 1, '16.00'),
(14, 5, '芝士奶盖茶', '18.00', 1, '18.00'),
(15, 6, '芒果冰沙', '16.00', 1, '16.00'),
(16, 6, '芝士奶盖茶', '18.00', 1, '18.00'),
(17, 7, '芒果冰沙', '16.00', 1, '16.00'),
(18, 7, '芝士奶盖茶', '18.00', 1, '18.00'),
(19, 8, '红豆布丁奶茶', '14.00', 1, '14.00'),
(20, 8, '椰果奶茶', '13.00', 1, '13.00');

-- --------------------------------------------------------

--
-- 表的结构 `points_log`
--

CREATE TABLE `points_log` (
  `id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL COMMENT '会员ID',
  `change_amount` int(11) NOT NULL COMMENT '变动积分(正为增加，负为减少)',
  `reason` varchar(100) NOT NULL COMMENT '变动原因',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='积分变动记录表';

--
-- 转存表中的数据 `points_log`
--

INSERT INTO `points_log` (`id`, `member_id`, `change_amount`, `reason`, `created_at`) VALUES
(1, 1, 100, '新会员注册赠送', '2026-05-15 11:32:25'),
(2, 1, 50, '消费赠送', '2026-05-15 11:32:25'),
(5, 3, 50, '新会员注册赠送', '2026-05-15 11:32:25'),
(6, 4, 100, '新会员注册赠送', '2026-05-15 11:38:52'),
(7, 4, 31, '消费赠送积分', '2026-05-15 12:21:47'),
(8, 1, 22, '消费赠送积分', '2026-05-15 12:46:35'),
(9, 1, 32, '消费赠送积分', '2026-05-19 11:30:09'),
(10, 1, 32, '消费赠送积分', '2026-05-19 11:30:34'),
(11, 1, 25, '消费赠送积分', '2026-05-20 11:52:16');

-- --------------------------------------------------------

--
-- 表的结构 `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `category` varchar(20) NOT NULL DEFAULT '奶茶',
  `stock` int(11) NOT NULL DEFAULT '50' COMMENT '当前库存'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 转存表中的数据 `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `category`, `stock`) VALUES
(1, '经典珍珠奶茶', '12.00', '奶茶', 19),
(2, '红豆布丁奶茶', '14.00', '奶茶', 47),
(3, '芒果冰沙', '16.00', '冰沙', 11),
(4, '柠檬绿茶', '10.00', '果茶', 24),
(5, '芝士奶盖茶', '18.00', '奶盖', 36),
(6, '椰果奶茶', '13.00', '奶茶', 19),
(7, '百香果双响炮', '15.00', '果茶', 18);

--
-- 转储表的索引
--

--
-- 表的索引 `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- 表的索引 `balance_log`
--
ALTER TABLE `balance_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`);

--
-- 表的索引 `members`
--
ALTER TABLE `members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- 表的索引 `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `order_date` (`order_date`);

--
-- 表的索引 `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- 表的索引 `points_log`
--
ALTER TABLE `points_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `member_id` (`member_id`);

--
-- 表的索引 `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- 在导出的表使用AUTO_INCREMENT
--

--
-- 使用表AUTO_INCREMENT `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用表AUTO_INCREMENT `balance_log`
--
ALTER TABLE `balance_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 使用表AUTO_INCREMENT `members`
--
ALTER TABLE `members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- 使用表AUTO_INCREMENT `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- 使用表AUTO_INCREMENT `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- 使用表AUTO_INCREMENT `points_log`
--
ALTER TABLE `points_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- 使用表AUTO_INCREMENT `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- 限制导出的表
--

--
-- 限制表 `balance_log`
--
ALTER TABLE `balance_log`
  ADD CONSTRAINT `balance_log_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;

--
-- 限制表 `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL;

--
-- 限制表 `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- 限制表 `points_log`
--
ALTER TABLE `points_log`
  ADD CONSTRAINT `points_log_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
