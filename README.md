# 件重尺管理系统 - 产品重量尺寸查询

## 功能说明

### 核心功能
- 产品件重尺数据展示（重量、尺寸）
- 关键词搜索（标题、SKU、编号、条码、货架）
- 分页浏览
- 管理员登录认证
- 数据增删改查
- 导出Excel（需登录）
- 多图上传与管理
- 图片预览与切换

### 图片管理
- 每个产品支持最多10张图片
- 图片命名规则：`pic/产品ID_序号.扩展名`
- 示例：`pic/1_1.jpg`, `pic/1_2.jpg`, `pic/2_1.png`
- 支持格式：jpg, jpeg, png, gif, bmp, webp

### 预览功能
- 滚轮缩放
- 拖动移动
- 点击缩略图切换
- 左右箭头键切换
- ESC关闭

## 文件结构

```
warehouse/
├── index.php                 # 主页面
├── product_dimensions.php     # 主页面（别名，重定向到index.php）
├── product_dimensions.sql     # 数据库脚本
├── login.php                 # 登录页面
├── logout.php                # 退出
├── user_management.php       # 用户管理（管理员）
├── get_images.php            # 图片API
├── config.ini.sample         # 配置模板
├── pic/                      # 图片目录
└── README.md
```

## 使用说明

### 1. 初始化数据库
```bash
mysql -u root -p
source e:/Python-GitHub/warehouse/product_dimensions.sql
```

### 2. 配置数据库连接
```bash
copy config.ini.sample config.ini
```
编辑 `config.ini` 配置数据库信息。

### 3. 默认账户
| 用户名 | 密码 | 角色 |
|--------|------|------|
| admin | admin123 | 管理员 |
| operator | operator123 | 操作员 |

## 图片命名说明

新版本使用：`pic/产品ID_序号.扩展名`

示例：`pic/1_1.jpg`, `pic/1_2.jpg`

如果之前有旧格式图片（`pic/1.jpg`），需要重命名为 `pic/1_1.jpg`。
