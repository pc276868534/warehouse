-- =====================================================
-- 件重尺管理系统 - 数据库初始化脚本
-- 适用于 MySQL 5.7+ / MariaDB 10.2+
-- 直接执行即可创建完整数据库
-- =====================================================

-- 创建数据库（如果不存在）
CREATE DATABASE IF NOT EXISTS `warehouse_db` 
    DEFAULT CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE `warehouse_db`;

-- =====================================================
-- 产品主表
-- =====================================================
DROP TABLE IF EXISTS `product_dimensions`;
CREATE TABLE `product_dimensions` (
    `ID` INT AUTO_INCREMENT PRIMARY KEY COMMENT '自增ID',
    `Product_ID` VARCHAR(100) NOT NULL COMMENT '产品ID',
    `Product_Title` VARCHAR(255) NOT NULL COMMENT '产品标题',
    `SKU_No` VARCHAR(100) DEFAULT '' COMMENT 'SKU编号',
    `Product_No` VARCHAR(100) DEFAULT '' COMMENT '产品编号',
    `Product_barcode` VARCHAR(100) DEFAULT '' COMMENT '产品条码',
    `Weight_kg` DECIMAL(10,3) DEFAULT 0 COMMENT '重量(kg)',
    `Length_cm` DECIMAL(10,2) DEFAULT 0 COMMENT '长度(cm)',
    `Width_cm` DECIMAL(10,2) DEFAULT 0 COMMENT '宽度(cm)',
    `Height_cm` DECIMAL(10,2) DEFAULT 0 COMMENT '高度(cm)',
    `Packaging` VARCHAR(100) DEFAULT '' COMMENT '包装方式',
    `Shelf_Location` VARCHAR(100) DEFAULT '' COMMENT '货架位置',
    `Create_Time` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `Update_Time` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    INDEX `idx_product_title` (`Product_Title`),
    INDEX `idx_sku` (`SKU_No`),
    INDEX `idx_barcode` (`Product_barcode`),
    INDEX `idx_shelf` (`Shelf_Location`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='产品件重尺信息表';

-- =====================================================
-- 用户管理表
-- =====================================================
DROP TABLE IF EXISTS `admin_users`;
CREATE TABLE `admin_users` (
    `ID` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE COMMENT '用户名',
    `password` VARCHAR(100) NOT NULL COMMENT '密码(明文存储)',
    `display_name` VARCHAR(100) DEFAULT '' COMMENT '显示名称',
    `role` ENUM('admin', 'operator') DEFAULT 'operator' COMMENT '角色：admin=管理员，operator=操作员',
    `status` TINYINT DEFAULT 1 COMMENT '状态：1=启用，0=禁用',
    `last_login` DATETIME DEFAULT NULL COMMENT '最后登录时间',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `update_time` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 包装选项管理表
-- =====================================================
DROP TABLE IF EXISTS `packaging_options`;
CREATE TABLE `packaging_options` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL UNIQUE COMMENT '包装名称',
    `sort_order` INT DEFAULT 0 COMMENT '排序',
    `create_time` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- 插入默认包装选项
-- =====================================================
INSERT INTO `packaging_options` (`name`, `sort_order`) VALUES
('纸箱', 1),
('塑料袋', 2),
('气泡袋', 3),
('信封', 4),
('木箱', 5),
('托盘', 6),
('裸装', 7),
('缠绕膜', 8);

-- =====================================================
-- 插入默认用户（密码均为明文）
-- =====================================================
INSERT INTO `admin_users` (`username`, `password`, `display_name`, `role`, `status`) VALUES
('admin', 'admin123', '系统管理员', 'admin', 1),
('operator', 'operator123', '操作员', 'operator', 1);

-- =====================================================
-- 插入测试数据
-- =====================================================
INSERT INTO `product_dimensions` 
(`Product_ID`, `Product_Title`, `SKU_No`, `Product_No`, `Product_barcode`, `Weight_kg`, `Length_cm`, `Width_cm`, `Height_cm`, `Packaging`, `Shelf_Location`) 
VALUES
('P001', '智能手表Pro', 'SKU-P001-001', 'PN-2024-001', '6901234567890', 0.085, 4.50, 3.80, 1.20, '纸箱', 'A-01-03'),
('P002', '无线蓝牙耳机', 'SKU-P002-001', 'PN-2024-002', '6901234567891', 0.045, 6.50, 5.80, 2.50, '纸箱', 'A-01-05'),
('P003', '移动电源20000mAh', 'SKU-P003-001', 'PN-2024-003', '6901234567892', 0.380, 15.00, 7.00, 2.50, '纸箱', 'A-02-02'),
('P004', 'Type-C数据线1米', 'SKU-P004-001', 'PN-2024-004', '6901234567893', 0.025, 1.50, 1.50, 0.80, '塑料袋', 'A-03-10'),
('P005', '手机保护套iPhone15', 'SKU-P005-001', 'PN-2024-005', '6901234567894', 0.035, 15.50, 7.80, 1.20, '气泡袋', 'B-01-04'),
('P006', '钢化膜2片装', 'SKU-P006-001', 'PN-2024-006', '6901234567895', 0.020, 16.00, 7.50, 0.30, '信封', 'B-02-01'),
('P007', '蓝牙音箱便携版', 'SKU-P007-001', 'PN-2024-007', '6901234567896', 0.250, 8.00, 8.00, 5.00, '纸箱', 'B-03-02'),
('P008', '无线充电器15W', 'SKU-P008-001', 'PN-2024-008', '6901234567897', 0.120, 10.00, 10.00, 1.50, '纸箱', 'C-01-06'),
('P009', '自拍杆铝合金', 'SKU-P009-001', 'PN-2024-009', '6901234567898', 0.180, 20.00, 4.50, 3.50, '塑料袋', 'C-03-08'),
('P010', 'USB扩展坞', 'SKU-P010-001', 'PN-2024-010', '6901234567899', 0.095, 12.00, 6.00, 1.80, '纸箱', 'D-01-02'),
('P011', '笔记本电脑支架', 'SKU-P011-001', 'PN-2024-011', '6901234567900', 0.350, 28.00, 22.00, 0.50, '纸箱', 'D-02-05'),
('P012', '机械键盘87键', 'SKU-P012-001', 'PN-2024-012', '6901234567901', 0.880, 35.50, 12.50, 4.00, '纸箱', 'D-03-01'),
('P013', '游戏鼠标RGB', 'SKU-P013-001', 'PN-2024-013', '6901234567902', 0.120, 12.50, 7.00, 4.00, '纸箱', 'E-01-04'),
('P014', '显示器挂灯', 'SKU-P014-001', 'PN-2024-014', '6901234567903', 0.450, 45.00, 10.00, 4.50, '纸箱', 'E-02-07'),
('P015', '桌面收纳盒', 'SKU-P015-001', 'PN-2024-015', '6901234567904', 0.280, 25.00, 15.00, 12.00, '纸箱', 'E-03-09');

-- =====================================================
-- 创建成功提示
-- =====================================================
SELECT '数据库初始化完成！' AS '状态';
SELECT '默认账号: admin / admin123 (管理员)' AS '提示' UNION ALL
SELECT '操作员账号: operator / operator123' AS '提示';
