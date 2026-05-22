<?php
// =====================================================
// 件重尺（产品重量尺寸）展示与查询系统
// =====================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(60);

// 引入数据库配置
$config = parse_ini_file('config.ini', true);
$servername = $config['database']['servername'];
$username = $config['database']['username'];
$password = $config['database']['password'];
$dbname = $config['database']['dbname'];

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("数据库连接失败: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// 加载包装选项
$packaging_options = [];
$pkg_result = $conn->query("SELECT `name` FROM `packaging_options` ORDER BY `sort_order` ASC, `id` ASC");
if ($pkg_result) {
    while ($pkg_row = $pkg_result->fetch_assoc()) {
        $packaging_options[] = $pkg_row['name'];
    }
}

// ============ 图片管理函数 ============
$upload_dir = 'pic/';

// 获取产品的所有图片
function getProductImages($id, $upload_dir = 'pic/') {
    $extensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
    $images = [];
    $max_images = 10;
    
    for ($i = 1; $i <= $max_images; $i++) {
        foreach ($extensions as $ext) {
            $path = $upload_dir . $id . '_' . $i . '.' . $ext;
            if (file_exists($path)) {
                $images[] = [
                    'index' => $i,
                    'path' => $path,
                    'ext' => $ext,
                    'name' => $id . '_' . $i . '.' . $ext
                ];
                break;
            }
        }
    }
    return $images;
}

// 获取下一个图片序号
function getNextImageIndex($id, $upload_dir) {
    $images = getProductImages($id, $upload_dir);
    if (empty($images)) return 1;
    
    $used_indices = array_column($images, 'index');
    for ($i = 1; $i <= 10; $i++) {
        if (!in_array($i, $used_indices)) return $i;
    }
    return 1;
}

// 删除产品的所有图片
function deleteProductImages($id, $upload_dir = 'pic/') {
    $extensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
    for ($i = 1; $i <= 10; $i++) {
        foreach ($extensions as $ext) {
            $path = $upload_dir . $id . '_' . $i . '.' . $ext;
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }
}

// ============ 用户权限 ============
$is_logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$is_admin = $is_logged_in && $_SESSION['admin_role'] === 'admin';
$current_user = $is_logged_in ? $_SESSION['admin_display_name'] : '';

// 处理管理员操作
$message = '';
$message_type = 'success';

if ($is_admin && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    // ============ 添加产品 ============
    if ($action === 'add') {
        $product_id = isset($_POST['product_id']) ? trim($_POST['product_id']) : '';
        $product_title = isset($_POST['product_title']) ? trim($_POST['product_title']) : '';
        $sku_no = isset($_POST['sku_no']) ? trim($_POST['sku_no']) : '';
        $product_no = isset($_POST['product_no']) ? trim($_POST['product_no']) : '';
        $barcode = isset($_POST['barcode']) ? trim($_POST['barcode']) : '';
        $weight = isset($_POST['weight']) ? floatval($_POST['weight']) : 0;
        $length = isset($_POST['length']) ? floatval($_POST['length']) : 0;
        $width = isset($_POST['width']) ? floatval($_POST['width']) : 0;
        $height = isset($_POST['height']) ? floatval($_POST['height']) : 0;
        $shelf_location = isset($_POST['shelf_location']) ? trim($_POST['shelf_location']) : '';
        $packaging = isset($_POST['packaging']) ? trim($_POST['packaging']) : '';
        
        $insert_sql = "INSERT INTO `product_dimensions` 
            (`Product_ID`, `Product_Title`, `SKU_No`, `Product_No`, `Product_barcode`, `Weight_kg`, `Length_cm`, `Width_cm`, `Height_cm`, `Packaging`, `Shelf_Location`) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insert_sql);
        $stmt->bind_param("sssssddddss", $product_id, $product_title, $sku_no, $product_no, $barcode, $weight, $length, $width, $height, $packaging, $shelf_location);
        
        if ($stmt->execute()) {
            $message = "产品添加成功";
        } else {
            $message = "添加失败: " . $conn->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
    
    // ============ 更新产品 ============
    elseif ($action === 'update') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $product_id = isset($_POST['product_id']) ? trim($_POST['product_id']) : '';
        $product_title = isset($_POST['product_title']) ? trim($_POST['product_title']) : '';
        $sku_no = isset($_POST['sku_no']) ? trim($_POST['sku_no']) : '';
        $product_no = isset($_POST['product_no']) ? trim($_POST['product_no']) : '';
        $barcode = isset($_POST['barcode']) ? trim($_POST['barcode']) : '';
        $weight = isset($_POST['weight']) ? floatval($_POST['weight']) : 0;
        $length = isset($_POST['length']) ? floatval($_POST['length']) : 0;
        $width = isset($_POST['width']) ? floatval($_POST['width']) : 0;
        $height = isset($_POST['height']) ? floatval($_POST['height']) : 0;
        $shelf_location = isset($_POST['shelf_location']) ? trim($_POST['shelf_location']) : '';
        $packaging = isset($_POST['packaging']) ? trim($_POST['packaging']) : '';
        
        $update_sql = "UPDATE `product_dimensions` SET 
            `Product_ID` = ?, `Product_Title` = ?, `SKU_No` = ?, `Product_No` = ?, 
            `Product_barcode` = ?, `Weight_kg` = ?, `Length_cm` = ?, `Width_cm` = ?, `Height_cm` = ?, `Packaging` = ?, `Shelf_Location` = ?
            WHERE `ID` = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("sssssddddssi", $product_id, $product_title, $sku_no, $product_no, $barcode, $weight, $length, $width, $height, $packaging, $shelf_location, $id);
        
        if ($stmt->execute()) {
            $message = "产品更新成功";
        } else {
            $message = "更新失败: " . $conn->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
    
    // ============ 删除产品 ============
    elseif ($action === 'delete') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        deleteProductImages($id);
        
        $delete_sql = "DELETE FROM `product_dimensions` WHERE `ID` = ?";
        $stmt = $conn->prepare($delete_sql);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $message = "产品删除成功";
        } else {
            $message = "删除失败";
            $message_type = 'error';
        }
        $stmt->close();
    }
    
    // ============ 删除单张图片 ============
    elseif ($action === 'delete_image') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $index = isset($_POST['index']) ? intval($_POST['index']) : 1;
        
        $extensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
        $deleted = false;
        foreach ($extensions as $ext) {
            $path = $upload_dir . $id . '_' . $index . '.' . $ext;
            if (file_exists($path)) {
                unlink($path);
                $deleted = true;
                break;
            }
        }
        if ($deleted) {
            $message = "图片删除成功";
        } else {
            $message = "图片不存在";
            $message_type = 'error';
        }
    }
    
    // ============ 上传图片（支持多张） ============
    elseif ($action === 'upload_images') {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        // 确保上传目录存在
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
        $uploaded_count = 0;
        $errors = [];
        
        // 检查是否有文件上传
        if (!isset($_FILES['images']) || $_FILES['images']['error'][0] === UPLOAD_ERR_NO_FILE) {
            $message = "请选择要上传的图片";
            $message_type = 'error';
        } else {
            // 标准化 $_FILES 数组（处理单文件和多文件）
            $files = [];
            if (is_array($_FILES['images']['name'])) {
                // 多文件
                $count = count($_FILES['images']['name']);
                for ($i = 0; $i < $count; $i++) {
                    $files[] = [
                        'name' => $_FILES['images']['name'][$i],
                        'tmp_name' => $_FILES['images']['tmp_name'][$i],
                        'error' => $_FILES['images']['error'][$i],
                        'size' => $_FILES['images']['size'][$i]
                    ];
                }
            } else {
                // 单文件
                $files[] = $_FILES['images'];
            }
            
            // 获取已使用的序号
            $used_indices = [];
            $existing_images = getProductImages($id, $upload_dir);
            foreach ($existing_images as $img) {
                $used_indices[] = $img['index'];
            }
            
            $next_index = 1;
            
            foreach ($files as $file) {
                // 检查上传错误
                if ($file['error'] === UPLOAD_ERR_INI_SIZE) {
                    $errors[] = $file['name'] . ' (文件太大)';
                    continue;
                } elseif ($file['error'] === UPLOAD_ERR_FORM_SIZE) {
                    $errors[] = $file['name'] . ' (文件太大)';
                    continue;
                } elseif ($file['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = $file['name'] . ' (错误:' . $file['error'] . ')';
                    continue;
                }
                
                // 检查文件名
                if (empty($file['name'])) continue;
                
                $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                
                if (!in_array($file_ext, $allowed_ext)) {
                    $errors[] = $file['name'] . ' (格式不支持)';
                    continue;
                }
                
                // 找下一个可用序号
                while (in_array($next_index, $used_indices) && $next_index <= 10) {
                    $next_index++;
                }
                if ($next_index > 10) $next_index = 1; // 覆盖第一张
                
                $new_filename = $upload_dir . $id . '_' . $next_index . '.' . $file_ext;
                
                if (move_uploaded_file($file['tmp_name'], $new_filename)) {
                    $uploaded_count++;
                    $used_indices[] = $next_index;
                    $next_index++;
                } else {
                    $errors[] = $file['name'] . ' (保存失败)';
                }
            }
            
            if ($uploaded_count > 0) {
                $message = "成功上传 " . $uploaded_count . " 张图片";
            }
            if (!empty($errors)) {
                $message .= ($message ? '，' : '') . "失败 " . count($errors) . " 张: " . implode(', ', $errors);
                $message_type = 'error';
            }
            if ($uploaded_count === 0 && empty($errors)) {
                $message = "没有上传任何图片";
                $message_type = 'error';
            }
        }
    }
}

// ============ 导出Excel ============
if (isset($_GET['export']) && $_GET['export'] === 'excel') {
    if (!$is_logged_in) {
        header('Location: login.php');
        exit;
    }
    
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename=product_dimensions_' . date('Ymd') . '.xls');
    
    echo "ID\t产品ID\t产品标题\tSKU编号\t产品编号\t条码\t重量(kg)\t长度(cm)\t宽度(cm)\t高度(cm)\t包装\t货架位置\n";
    
    $export_sql = "SELECT * FROM `product_dimensions` ORDER BY `ID` ASC";
    $export_result = $conn->query($export_sql);
    
    while ($row = $export_result->fetch_assoc()) {
        echo $row['ID'] . "\t";
        echo $row['Product_ID'] . "\t";
        echo $row['Product_Title'] . "\t";
        echo $row['SKU_No'] . "\t";
        echo $row['Product_No'] . "\t";
        echo $row['Product_barcode'] . "\t";
        echo $row['Weight_kg'] . "\t";
        echo $row['Length_cm'] . "\t";
        echo $row['Width_cm'] . "\t";
        echo $row['Height_cm'] . "\t";
        echo $row['Packaging'] . "\t";
        echo $row['Shelf_Location'] . "\n";
    }
    
    $conn->close();
    exit;
}

// ============ 分页和搜索 ============
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

$search = isset($_POST['search']) ? trim($conn->real_escape_string($_POST['search'])) : '';
$search_get = isset($_GET['search']) ? trim($conn->real_escape_string($_GET['search'])) : '';
$search = $search ?: $search_get;

$where_clause = '';
if ($search !== '') {
    $where_clause = "WHERE (`Product_Title` LIKE '%$search%' 
                      OR `SKU_No` LIKE '%$search%' 
                      OR `Product_No` LIKE '%$search%' 
                      OR `Product_barcode` LIKE '%$search%'
                      OR `Product_ID` LIKE '%$search%'
                      OR `Shelf_Location` LIKE '%$search%')";
}

$count_sql = "SELECT COUNT(*) as total FROM `product_dimensions` $where_clause";
$count_result = $conn->query($count_sql);
$total_rows = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_rows / $per_page);

$sql = "SELECT * FROM `product_dimensions` $where_clause ORDER BY `ID` ASC LIMIT $offset, $per_page";
$result = $conn->query($sql);

$highlight = $search;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>件重尺 - 产品重量尺寸查询</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 1600px;
            margin: 0 auto;
            background: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h2 {
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #4CAF50;
        }
        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .stats { color: #666; font-size: 14px; }
        .user-info { color: #666; font-size: 14px; }
        .user-info a { color: #2196F3; text-decoration: none; margin-left: 10px; }
        .search-form { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .search-form input[type="text"] {
            padding: 10px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            width: 300px;
            font-size: 14px;
        }
        input[type="submit"] {
            background-color: #4CAF50;
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            font-size: 14px;
        }
        input[type="submit"]:hover { background-color: #45a049; }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            color: white;
        }
        .btn-reset { background-color: #666; }
        .btn-reset:hover { background-color: #555; }
        .btn-add { background-color: #2196F3; }
        .btn-add:hover { background-color: #1976D2; }
        .btn-export { background-color: #FF9800; }
        .btn-export:hover { background-color: #F57C00; }
        .btn-edit { background-color: #2196F3; padding: 5px 12px; font-size: 12px; }
        .btn-delete { background-color: #f44336; padding: 5px 12px; font-size: 12px; }
        .btn-upload { background-color: #9C27B0; padding: 5px 12px; font-size: 12px; }
        .btn-upload:hover { background-color: #7B1FA2; }
        .message { padding: 12px; border-radius: 5px; margin-bottom: 20px; }
        .message.success { background-color: #e8f5e9; color: #2e7d32; border: 1px solid #4CAF50; }
        .message.error { background-color: #ffebee; color: #c62828; border: 1px solid #f44336; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 14px; }
        th, td { padding: 12px 10px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #4CAF50; color: white; font-weight: bold; white-space: nowrap; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        tr:hover { background-color: #f1f1f1; }
        .highlight { background-color: yellow; font-weight: bold; }
        .dimensions { text-align: center; }
        .dimension-value { font-weight: bold; color: #333; }
        .shelf-location { color: #E91E63; font-weight: bold; }
        .empty-result { text-align: center; padding: 40px; color: #999; }
        .pagination { display: flex; justify-content: center; align-items: center; gap: 5px; margin-top: 20px; flex-wrap: wrap; }
        .pagination a, .pagination span { padding: 8px 14px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; background: #fff; }
        .pagination a:hover { background-color: #4CAF50; color: white; border-color: #4CAF50; }
        .pagination .current { background-color: #4CAF50; color: white; border-color: #4CAF50; }
        .pagination .disabled { color: #ccc; cursor: not-allowed; }
        .footer { margin-top: 20px; text-align: center; color: #999; font-size: 12px; }
        .btn-preview { background-color: #FF9800; color: white; border: none; padding: 5px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; }
        .btn-preview:hover { background-color: #F57C00; }
        
        /* 模态窗口 */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.85); justify-content: center; align-items: center; }
        .modal.show { display: flex; }
        .modal-content { background: white; padding: 30px; border-radius: 8px; width: 550px; max-width: 90%; max-height: 90vh; overflow-y: auto; }
        .modal h3 { margin-top: 0; color: #333; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; color: #555; font-weight: bold; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .form-row { display: flex; gap: 15px; }
        .form-row .form-group { flex: 1; }
        .modal-buttons { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        
        /* 图片模态 */
        .image-modal .modal-content {
            background: transparent;
            width: 95vw;
            max-width: 1400px;
            height: 95vh;
            max-height: 900px;
            padding: 50px 20px 20px;
            display: flex;
            flex-direction: column;
        }
        .preview-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .preview-container {
            flex: 1;
            position: relative;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: auto;
            background: rgba(0,0,0,0.3);
            border-radius: 8px;
        }
        .preview-container img {
            max-width: 100%;
            max-height: 100%;
            width: auto;
            height: auto;
            border: 3px solid #fff;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.5);
            cursor: move;
            transform-origin: center center;
            transition: transform 0.1s ease;
        }
        .modal-info { color: white; margin: 15px 0 10px; font-size: 16px; text-align: center; }
        .modal-close {
            position: fixed;
            top: env(safe-area-inset-top, 15px);
            right: env(safe-area-inset-right, 15px);
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            width: 50px;
            height: 50px;
            line-height: 50px;
            text-align: center;
            background: rgba(0,0,0,0.6);
            border-radius: 50%;
            z-index: 1001;
            touch-action: manipulation;
            -webkit-tap-highlight-color: rgba(255,255,255,0.3);
        }
        .modal-close:hover { background: rgba(0,0,0,0.8); }

        /* 移动端关闭按钮优化 - 固定在顶部中央下方，更容易点击 */
        @media screen and (max-width: 768px) {
            .image-modal .modal-close {
                top: auto;
                bottom: auto;
                right: auto;
                left: 50%;
                transform: translateX(50%);
                top: env(safe-area-inset-top, 10px);
                width: 60px;
                height: 60px;
                line-height: 60px;
                font-size: 32px;
                background: rgba(0,0,0,0.7);
            }
            
            /* 图片模态内容在移动端调整padding */
            .image-modal .modal-content {
                padding-top: 80px;
            }
        }
        .modal-error { color: #ff6b6b; padding: 40px; font-size: 18px; }
        .zoom-hint { color: rgba(255,255,255,0.6); font-size: 12px; text-align: center; }
        
        /* 图片切换控制 */
        .image-nav {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 10px;
            margin-top: 15px;
            flex-wrap: wrap;
        }
        .image-nav .nav-btn {
            background: rgba(255,255,255,0.2);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .image-nav .nav-btn:hover { background: rgba(255,255,255,0.4); }
        .image-nav .nav-btn:disabled { background: rgba(255,255,255,0.1); color: rgba(255,255,255,0.3); cursor: not-allowed; }
        .image-nav .page-indicator { color: white; font-size: 14px; padding: 8px 15px; background: rgba(255,255,255,0.1); border-radius: 4px; }
        .image-nav .thumbs-list { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; margin-top: 10px; max-height: 80px; overflow-y: auto; }
        .image-nav .thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border: 2px solid transparent;
            border-radius: 4px;
            cursor: pointer;
            opacity: 0.6;
            transition: all 0.2s;
        }
        .image-nav .thumb:hover { opacity: 1; }
        .image-nav .thumb.active { border-color: #FF9800; opacity: 1; }
        
        /* 上传多图 */
        .upload-section { background: #f5f5f5; padding: 15px; border-radius: 5px; margin-top: 15px; }
        .upload-section h4 { margin: 0 0 10px 0; color: #333; }
        .file-list { margin-top: 10px; }
        .file-item { display: flex; align-items: center; gap: 10px; padding: 8px; background: white; border-radius: 4px; margin-bottom: 5px; }
        .file-item img { width: 50px; height: 50px; object-fit: cover; border-radius: 4px; }
        .file-item .file-info { flex: 1; font-size: 12px; color: #666; }
        .file-item .file-remove { color: #f44336; cursor: pointer; font-size: 18px; }
        .existing-images { margin-top: 15px; }
        .existing-images h5 { margin: 0 0 10px 0; color: #333; }
        .image-grid { display: flex; flex-wrap: wrap; gap: 10px; }
        .image-thumb { position: relative; width: 80px; }
        .image-thumb img { width: 80px; height: 80px; object-fit: cover; border-radius: 4px; border: 2px solid #ddd; }
        .image-thumb .delete-btn {
            position: absolute;
            top: -8px;
            right: -8px;
            width: 20px;
            height: 20px;
            background: #f44336;
            color: white;
            border: none;
            border-radius: 50%;
            font-size: 12px;
            cursor: pointer;
            line-height: 20px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>件重尺 - 产品重量尺寸查询</h2>
    
    <div class="header-bar">
        <div>
            <div class="stats">
                共 <strong><?php echo $total_rows; ?></strong> 条记录
                <?php if ($search): ?>
                    | 搜索: <strong><?php echo htmlspecialchars($search); ?></strong>
                <?php endif; ?>
            </div>
            <?php if ($is_logged_in): ?>
            <div class="user-info">
                欢迎, <strong><?php echo htmlspecialchars($current_user); ?></strong>
                <?php if ($is_admin): ?>
                    <a href="user_management.php">用户管理</a>
                <?php endif; ?>
                <a href="logout.php">退出</a>
            </div>
            <?php endif; ?>
        </div>
        
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <?php if ($is_admin): ?>
            <button class="btn btn-add" onclick="openAddModal()">+ 添加产品</button>
            <?php endif; ?>
            <?php if ($is_logged_in): ?>
            <button class="btn btn-export" onclick="location.href='?export=excel<?php echo $search ? '&search='.urlencode($search) : ''; ?>'">导出Excel</button>
            <?php endif; ?>
            <form method="post" class="search-form" style="margin:0;">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="产品标题、SKU、编号、条码或货架">
                <input type="submit" value="搜索">
                <?php if ($search): ?>
                <a href="index.php"><button type="button" class="btn btn-reset">重置</button></a>
                <?php endif; ?>
                <?php if (!$is_logged_in): ?>
                <a href="login.php"><button type="button" class="btn btn-add">登录</button></a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="message <?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>产品ID</th>
                <th>产品标题</th>
                <th>SKU编号</th>
                <th>产品编号</th>
                <th>条码</th>
                <th style="text-align:center;">重量(kg)</th>
                <th style="text-align:center;">长(cm)</th>
                <th style="text-align:center;">宽(cm)</th>
                <th style="text-align:center;">高(cm)</th>
                <th>包装</th>
                <th>货架位置</th>
                <th style="text-align:center;">图片</th>
                <?php if ($is_admin): ?><th style="text-align:center;">操作</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $highlight_text = function($text) use ($highlight) {
                        if ($highlight === '') return htmlspecialchars($text);
                        return preg_replace('/(' . preg_quote($highlight, '/') . ')/i', '<span class="highlight">$1</span>', htmlspecialchars($text));
                    };
                    
                    // 获取图片列表
                    $images = getProductImages($row["ID"]);
                    $has_pic = !empty($images);
                    $image_count = count($images);
                    $images_json = json_encode($images); // 直接输出JSON给JavaScript，不要转义
                    
                    echo "<tr>";
                    echo "<td>" . $row["ID"] . "</td>";
                    echo "<td>" . $highlight_text($row["Product_ID"]) . "</td>";
                    echo "<td>" . $highlight_text($row["Product_Title"]) . "</td>";
                    echo "<td>" . $highlight_text($row["SKU_No"]) . "</td>";
                    echo "<td>" . $highlight_text($row["Product_No"]) . "</td>";
                    echo "<td>" . $highlight_text($row["Product_barcode"]) . "</td>";
                    echo "<td class='dimensions'><span class='dimension-value'>" . number_format($row["Weight_kg"], 3) . "</span></td>";
                    echo "<td class='dimensions'><span class='dimension-value'>" . number_format($row["Length_cm"], 2) . "</span></td>";
                    echo "<td class='dimensions'><span class='dimension-value'>" . number_format($row["Width_cm"], 2) . "</span></td>";
                    echo "<td class='dimensions'><span class='dimension-value'>" . number_format($row["Height_cm"], 2) . "</span></td>";
                    echo "<td>" . htmlspecialchars($row["Packaging"] ?? '') . "</td>";
                    echo "<td>" . ($row["Shelf_Location"] ? "<span class='shelf-location'>" . $highlight_text($row["Shelf_Location"]) . "</span>" : "-") . "</td>";
                    echo "<td class='preview-cell'>";
                    if ($has_pic) {
                        // 直接输出JSON，不转义，因为它是JavaScript代码
                        echo "<button class='btn-preview' onclick='previewImages(" . $row["ID"] . ", \"" . htmlspecialchars($row["Product_Title"], ENT_QUOTES, 'UTF-8') . "\", " . $images_json . ")'>预览(" . $image_count . ")</button>";
                    } else {
                        echo "<span style='color:#999;'>无图</span>";
                    }
                    echo "</td>";
                    if ($is_admin) {
                        echo "<td class='dimensions'>";
                        echo "<button class='btn btn-edit' onclick='openEditModal(" . $row["ID"] . ")'>编辑</button> ";
                        echo "<button class='btn btn-upload' onclick='openUploadModal(" . $row["ID"] . ", \"" . addslashes($row["Product_Title"]) . "\")'>上传图片</button> ";
                        echo "<button class='btn btn-delete' onclick='confirmDelete(" . $row["ID"] . ", \"" . addslashes($row["Product_Title"]) . "\")'>删除</button>";
                        echo "</td>";
                    }
                    echo "</tr>";
                }
            } else {
                $colspan = $is_admin ? 14 : 13;
                echo "<tr><td colspan='$colspan' class='empty-result'>未找到相关产品记录</td></tr>";
            }
            ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page-1; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">上一页</a>
        <?php else: ?>
            <span class="disabled">上一页</span>
        <?php endif; ?>
        
        <?php
        $start = max(1, $page - 2);
        $end = min($total_pages, $page + 2);
        if ($start > 1) {
            echo "<a href='?page=1".($search ? '&search='.urlencode($search) : '')."'>1</a>";
            if ($start > 2) echo "<span>...</span>";
        }
        for ($i = $start; $i <= $end; $i++) {
            if ($i == $page) {
                echo "<span class='current'>$i</span>";
            } else {
                echo "<a href='?page=$i".($search ? '&search='.urlencode($search) : '')."'>$i</a>";
            }
        }
        if ($end < $total_pages) {
            if ($end < $total_pages - 1) echo "<span>...</span>";
            echo "<a href='?page=$total_pages".($search ? '&search='.urlencode($search) : '')."'>$total_pages</a>";
        }
        ?>
        
        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page+1; ?><?php echo $search ? '&search='.urlencode($search) : ''; ?>">下一页</a>
        <?php else: ?>
            <span class="disabled">下一页</span>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="footer">
        © <?php echo date('Y'); ?> 件重尺管理系统 | <?php echo $is_logged_in ? '已登录' : '未登录'; ?> | 
        技术支持：<a href="mailto:276868534@qq.com" style="color:#2196F3;">276868534@qq.com</a>
    </div>
</div>

<!-- 图片预览模态窗口 -->
<div id="imageModal" class="modal image-modal">
    <div class="modal-content">
        <span class="modal-close" onclick="closeImageModal()">&times;</span>
        <div class="preview-wrapper">
            <div class="preview-container" id="previewContainer">
                <img id="previewImg" src="" alt="产品图片">
            </div>
            <div class="modal-info" id="modalInfo"></div>
            <div class="image-nav" id="imageNav"></div>
        </div>
        <div class="zoom-hint">滚轮缩放 | 拖动移动 | 点击下方缩略图切换 | ESC关闭</div>
    </div>
</div>

<!-- 添加产品模态窗口 -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <h3>添加产品</h3>
        <form method="post">
            <input type="hidden" name="action" value="add">
            <div class="form-row">
                <div class="form-group">
                    <label>产品ID *</label>
                    <input type="text" name="product_id" required>
                </div>
                <div class="form-group">
                    <label>产品标题 *</label>
                    <input type="text" name="product_title" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>SKU编号</label>
                    <input type="text" name="sku_no">
                </div>
                <div class="form-group">
                    <label>产品编号</label>
                    <input type="text" name="product_no">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>条码</label>
                    <input type="text" name="barcode">
                </div>
                <div class="form-group">
                    <label>包装</label>
                    <select name="packaging" class="form-select">
                        <option value="">-- 请选择 --</option>
                        <?php foreach ($packaging_options as $opt): ?>
                        <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>货架位置</label>
                    <input type="text" name="shelf_location" placeholder="如: A-01-03">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>重量(kg)</label>
                    <input type="number" step="0.001" name="weight" value="0">
                </div>
                <div class="form-group">
                    <label>长度(cm)</label>
                    <input type="number" step="0.01" name="length" value="0">
                </div>
                <div class="form-group">
                    <label>宽度(cm)</label>
                    <input type="number" step="0.01" name="width" value="0">
                </div>
                <div class="form-group">
                    <label>高度(cm)</label>
                    <input type="number" step="0.01" name="height" value="0">
                </div>
            </div>
            <div class="modal-buttons">
                <button type="button" class="btn btn-reset" onclick="closeModal('addModal')">取消</button>
                <button type="submit" class="btn btn-add">添加</button>
            </div>
        </form>
    </div>
</div>

<!-- 编辑产品模态窗口 -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <h3>编辑产品</h3>
        <form method="post">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-row">
                <div class="form-group">
                    <label>产品ID *</label>
                    <input type="text" name="product_id" id="edit_product_id" required>
                </div>
                <div class="form-group">
                    <label>产品标题 *</label>
                    <input type="text" name="product_title" id="edit_product_title" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>SKU编号</label>
                    <input type="text" name="sku_no" id="edit_sku_no">
                </div>
                <div class="form-group">
                    <label>产品编号</label>
                    <input type="text" name="product_no" id="edit_product_no">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>条码</label>
                    <input type="text" name="barcode" id="edit_barcode">
                </div>
                <div class="form-group">
                    <label>包装</label>
                    <select name="packaging" id="edit_packaging" class="form-select">
                        <option value="">-- 请选择 --</option>
                        <?php foreach ($packaging_options as $opt): ?>
                        <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>货架位置</label>
                    <input type="text" name="shelf_location" id="edit_shelf_location" placeholder="如: A-01-03">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>重量(kg)</label>
                    <input type="number" step="0.001" name="weight" id="edit_weight">
                </div>
                <div class="form-group">
                    <label>长度(cm)</label>
                    <input type="number" step="0.01" name="length" id="edit_length">
                </div>
                <div class="form-group">
                    <label>宽度(cm)</label>
                    <input type="number" step="0.01" name="width" id="edit_width">
                </div>
                <div class="form-group">
                    <label>高度(cm)</label>
                    <input type="number" step="0.01" name="height" id="edit_height">
                </div>
            </div>
            
            <!-- 图片管理区域 -->
            <div class="existing-images" id="editExistingImages" style="margin-top:15px;"></div>
            <div style="margin-top:10px;">
                <button type="button" class="btn btn-upload" onclick="openUploadFromEdit()">上传/管理图片</button>
                <span id="editImageCount" style="color:#666;font-size:12px;margin-left:10px;"></span>
            </div>
            
            <div class="modal-buttons">
                <button type="button" class="btn btn-reset" onclick="closeModal('editModal')">取消</button>
                <button type="submit" class="btn btn-add">保存</button>
            </div>
        </form>
    </div>
</div>

<!-- 上传图片模态窗口 -->
<div id="uploadModal" class="modal">
    <div class="modal-content">
        <h3>上传产品图片</h3>
        <p id="uploadProductInfo" style="color:#666;margin-bottom:15px;"></p>
        
        <!-- 已有图片 -->
        <div class="existing-images" id="existingImages"></div>
        
        <!-- 上传表单 -->
        <form method="post" enctype="multipart/form-data" style="margin-top:15px;">
            <input type="hidden" name="action" value="upload_images">
            <input type="hidden" name="id" id="upload_id">
            <div class="form-group">
                <label>选择图片文件（可多选）</label>
                <input type="file" name="images[]" accept="image/*" multiple id="imageInput" onchange="previewSelectedFiles(this)">
            </div>
            <p style="color:#999;font-size:12px;">支持: <strong>jpg, png, gif, bmp, webp</strong>，最多10张</p>
            
            <!-- 预览已选文件 -->
            <div id="selectedFilesPreview" style="margin-top:10px;"></div>
            
            <div class="modal-buttons">
                <button type="button" class="btn btn-reset" onclick="closeModal('uploadModal')">取消</button>
                <button type="submit" class="btn btn-upload">上传</button>
            </div>
        </form>
    </div>
</div>

<!-- 删除确认模态窗口 -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3>确认删除</h3>
        <p id="deleteMessage"></p>
        <form method="post">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="delete_id">
            <div class="modal-buttons">
                <button type="button" class="btn btn-add" onclick="closeModal('deleteModal')">取消</button>
                <button type="submit" class="btn btn-delete">确认删除</button>
            </div>
        </form>
    </div>
</div>

<script>
// ============ 图片预览 ============
var currentScale = 1;
var isDragging = false;
var startX, startY, imgX = 0, imgY = 0;
var previewImg;
var currentImages = [];
var currentImageIndex = 0;

function previewImages(productId, title, images) {
    var modal = document.getElementById('imageModal');
    var container = document.getElementById('previewContainer');
    
    // 确保 previewImg 存在
    if (!document.getElementById('previewImg')) {
        container.innerHTML = '<img id="previewImg" src="" alt="产品图片">';
    }
    previewImg = document.getElementById('previewImg');
    
    currentImages = images;
    currentImageIndex = 0;
    
    // 重置状态
    currentScale = 1;
    imgX = 0;
    imgY = 0;
    container.scrollLeft = 0;
    container.scrollTop = 0;
    previewImg.style.transform = 'translate(0px, 0px) scale(1)';
    previewImg.style.display = 'block';
    
    if (images.length > 0) {
        previewImg.src = images[0].path;
        previewImg.onerror = function() {
            // 图片加载失败时显示错误信息
            var errorDiv = document.createElement('div');
            errorDiv.className = 'modal-error';
            errorDiv.textContent = '图片加载失败: ' + images[currentImageIndex].path;
            container.innerHTML = '';
            container.appendChild(errorDiv);
        };
        previewImg.onload = function() {
            // 图片加载成功时确保结构正确
            if (container.children.length === 0 || container.children[0] !== previewImg) {
                container.innerHTML = '';
                container.appendChild(previewImg);
            }
        };
        updateImageNav();
    } else {
        container.innerHTML = '<div class="modal-error">暂无图片</div>';
    }
    
    document.getElementById('modalInfo').textContent = '产品: ' + title;
    modal.classList.add('show');
}

function updateImageNav() {
    var nav = document.getElementById('imageNav');
    var total = currentImages.length;
    
    if (total <= 1) {
        nav.innerHTML = '<span class="page-indicator">1 / 1</span>';
        return;
    }
    
    var html = '';
    html += '<button class="nav-btn" onclick="prevImage()" ' + (currentImageIndex === 0 ? 'disabled' : '') + '>◀ 上一张</button>';
    html += '<span class="page-indicator">' + (currentImageIndex + 1) + ' / ' + total + '</span>';
    html += '<button class="nav-btn" onclick="nextImage()" ' + (currentImageIndex === total - 1 ? 'disabled' : '') + '>下一张 ▶</button>';
    
    // 缩略图列表
    html += '<div class="thumbs-list">';
    currentImages.forEach(function(img, idx) {
        html += '<img src="' + img.path + '" class="thumb ' + (idx === currentImageIndex ? 'active' : '') + '" onclick="goToImage(' + idx + ')">';
    });
    html += '</div>';
    
    nav.innerHTML = html;
}

function prevImage() {
    if (currentImageIndex > 0) {
        goToImage(currentImageIndex - 1);
    }
}

function nextImage() {
    if (currentImageIndex < currentImages.length - 1) {
        goToImage(currentImageIndex + 1);
    }
}

function goToImage(index) {
    if (index >= 0 && index < currentImages.length) {
        currentImageIndex = index;
        var container = document.getElementById('previewContainer');
        
        // 确保 previewImg 存在
        if (!document.getElementById('previewImg')) {
            var newImg = document.createElement('img');
            newImg.id = 'previewImg';
            newImg.alt = '产品图片';
            container.innerHTML = '';
            container.appendChild(newImg);
        }
        previewImg = document.getElementById('previewImg');
        
        // 重置缩放和位置
        currentScale = 1;
        imgX = 0;
        imgY = 0;
        container.scrollLeft = 0;
        container.scrollTop = 0;
        previewImg.style.transform = 'translate(0px, 0px) scale(1)';
        previewImg.style.display = 'block';
        
        previewImg.src = currentImages[index].path;
        updateImageNav();
    }
}

function closeImageModal() {
    document.getElementById('imageModal').classList.remove('show');
    document.getElementById('previewContainer').innerHTML = '<img id="previewImg" src="" alt="产品图片">';
    previewImg = document.getElementById('previewImg');
}

// 滚轮缩放
document.getElementById('previewContainer').addEventListener('wheel', function(e) {
    e.preventDefault();
    var delta = e.deltaY > 0 ? -0.1 : 0.1;
    currentScale = Math.max(0.2, Math.min(10, currentScale + delta));
    if (previewImg) {
        previewImg.style.transform = 'translate(' + imgX + 'px, ' + imgY + 'px) scale(' + currentScale + ')';
    }
});

// 拖动
var container = document.getElementById('previewContainer');
container.addEventListener('mousedown', function(e) {
    if (e.target === previewImg || e.target === container) {
        isDragging = true;
        startX = e.clientX - imgX;
        startY = e.clientY - imgY;
        if (previewImg) previewImg.style.cursor = 'grabbing';
    }
});

document.addEventListener('mousemove', function(e) {
    if (isDragging) {
        imgX = e.clientX - startX;
        imgY = e.clientY - startY;
        if (previewImg) {
            previewImg.style.transform = 'translate(' + imgX + 'px, ' + imgY + 'px) scale(' + currentScale + ')';
        }
    }
});

document.addEventListener('mouseup', function() {
    isDragging = false;
    if (previewImg) previewImg.style.cursor = 'move';
});

// 双击重置
container.addEventListener('dblclick', function(e) {
    if (e.target === previewImg) {
        currentScale = 1;
        imgX = 0;
        imgY = 0;
        container.scrollLeft = 0;
        container.scrollTop = 0;
        if (previewImg) {
            previewImg.style.transform = 'translate(0px, 0px) scale(1)';
        }
    }
});

// ============ 模态窗口 ============
function openAddModal() {
    document.getElementById('addModal').classList.add('show');
}

function openEditModal(id) {
    var rows = document.querySelectorAll('tbody tr');
    for (var i = 0; i < rows.length; i++) {
        var firstTd = rows[i].querySelector('td:first-child');
        if (firstTd && firstTd.textContent.trim() == id) {
            var tds = rows[i].querySelectorAll('td');
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_product_id').value = tds[1].textContent.trim();
            document.getElementById('edit_product_title').value = tds[2].textContent.trim();
            document.getElementById('edit_sku_no').value = tds[3].textContent.trim();
            document.getElementById('edit_product_no').value = tds[4].textContent.trim();
            document.getElementById('edit_barcode').value = tds[5].textContent.trim();
            document.getElementById('edit_weight').value = tds[6].textContent.trim();
            document.getElementById('edit_length').value = tds[7].textContent.trim();
            document.getElementById('edit_width').value = tds[8].textContent.trim();
            document.getElementById('edit_height').value = tds[9].textContent.trim();
            var pkgVal = tds[10].textContent.trim();
            var pkgSelect = document.getElementById('edit_packaging');
            var foundPkg = false;
            for (var oi = 0; oi < pkgSelect.options.length; oi++) {
                if (pkgSelect.options[oi].value === pkgVal) {
                    pkgSelect.selectedIndex = oi;
                    foundPkg = true;
                    break;
                }
            }
            if (!foundPkg && pkgVal) {
                var newOpt = document.createElement('option');
                newOpt.value = pkgVal;
                newOpt.textContent = pkgVal;
                newOpt.selected = true;
                pkgSelect.appendChild(newOpt);
            }
            document.getElementById('edit_shelf_location').value = tds[11].textContent.trim();
            break;
        }
    }
    
    // 显示加载中
    var imgContainer = document.getElementById('editExistingImages');
    imgContainer.innerHTML = '<h5>已有图片</h5><div class="image-grid" id="editImageGrid"><span style="color:#666;">加载中...</span></div>';
    document.getElementById('editImageCount').textContent = '';
    
    document.getElementById('editModal').classList.add('show');
    
    // 异步加载图片
    loadExistingImagesForEdit(id);
}

// 编辑页面专用：加载图片到编辑模态框
function loadExistingImagesForEdit(id) {
    fetch('get_images.php?id=' + id)
        .then(function(response) { return response.json(); })
        .then(function(images) { 
            renderEditImageGrid(images, id); 
            document.getElementById('editImageCount').textContent = '共 ' + images.length + ' 张图片';
        })
        .catch(function() { 
            renderEditImageGrid([], id);
        });
}

function renderEditImageGrid(images, productId) {
    var grid = document.getElementById('editImageGrid');
    if (!grid) return;
    
    if (images.length === 0) {
        grid.innerHTML = '<span style="color:#999;font-size:12px;">暂无图片</span>';
        return;
    }
    
    var html = '';
    images.forEach(function(img) {
        var path = 'pic/' + productId + '_' + img.index + '.' + img.ext;
        html += '<div class="image-thumb">';
        html += '<img src="' + path + '" alt="图片' + img.index + '">';
        html += '<button type="button" class="delete-btn" onclick="deleteSingleImage(' + productId + ', ' + img.index + ', true)">×</button>';
        html += '</div>';
    });
    grid.innerHTML = html;
}

// 从编辑页面打开上传模态框
function openUploadFromEdit() {
    var editId = document.getElementById('edit_id').value;
    var editTitle = document.getElementById('edit_product_title').value;
    closeModal('editModal');
    openUploadModal(editId, editTitle);
}

function openUploadModal(id, title) {
    document.getElementById('upload_id').value = id;
    document.getElementById('uploadProductInfo').textContent = '产品: ' + title + ' (ID: ' + id + ')';
    document.getElementById('selectedFilesPreview').innerHTML = '';
    document.getElementById('imageInput').value = '';
    
    // 先打开模态窗口（显示加载中）
    var container = document.getElementById('existingImages');
    container.innerHTML = '<h5>已有图片</h5><div class="image-grid" id="imageGrid"><span style="color:#666;">加载中...</span></div>';
    document.getElementById('uploadModal').classList.add('show');
    
    // 异步加载已有图片
    loadExistingImages(id);
}

function loadExistingImages(id) {
    // 使用 fetch 获取图片列表
    fetch('get_images.php?id=' + id)
        .then(function(response) { return response.json(); })
        .then(function(images) { renderImageGrid(images, id); })
        .catch(function() { 
            renderImageGrid([], id); // 出错时显示空
        });
}

function renderImageGrid(images, productId) {
    var grid = document.getElementById('imageGrid');
    if (images.length === 0) {
        grid.innerHTML = '<span style="color:#999;font-size:12px;">暂无图片</span>';
        return;
    }
    
    var html = '';
    images.forEach(function(img) {
        var path = 'pic/' + productId + '_' + img.index + '.' + img.ext;
        html += '<div class="image-thumb">';
        html += '<img src="' + path + '" alt="图片' + img.index + '">';
        html += '<button type="button" class="delete-btn" onclick="deleteSingleImage(' + productId + ', ' + img.index + ')">×</button>';
        html += '</div>';
    });
    grid.innerHTML = html;
}

function deleteSingleImage(productId, index, isFromEdit) {
    if (confirm('确定要删除这张图片吗？')) {
        var formData = new FormData();
        formData.append('action', 'delete_image');
        formData.append('id', productId);
        formData.append('index', index);
        
        fetch(window.location.pathname, {
            method: 'POST',
            body: formData
        })
        .then(function() {
            if (isFromEdit) {
                // 如果是从编辑模态框调用，刷新编辑页面的图片
                loadExistingImagesForEdit(productId);
            } else {
                // 从上传模态框调用
                loadExistingImages(productId);
            }
        });
    }
}

function previewSelectedFiles(input) {
    var preview = document.getElementById('selectedFilesPreview');
    if (!input.files || input.files.length === 0) {
        preview.innerHTML = '';
        return;
    }
    
    var html = '<div style="color:#666;font-size:12px;margin-bottom:5px;">已选择 ' + input.files.length + ' 个文件:</div>';
    var loadedCount = 0;
    
    for (var i = 0; i < input.files.length; i++) {
        var file = input.files[i];
        if (file.type.startsWith('image/')) {
            (function(f, index) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var sizeKB = f.size / 1024;
                    var sizeStr = sizeKB > 1024 ? (sizeKB / 1024).toFixed(1) + ' MB' : sizeKB.toFixed(1) + ' KB';
                    
                    var itemHtml = '<div class="file-item">';
                    itemHtml += '<img src="' + e.target.result + '">';
                    itemHtml += '<div class="file-info">' + f.name + '<br><span style="color:#999;">' + sizeStr + '</span></div>';
                    itemHtml += '</div>';
                    
                    // 在正确位置插入
                    var existingHtml = preview.innerHTML;
                    var insertPos = existingHtml.indexOf('</div>', existingHtml.indexOf('</div>') + 1);
                    if (insertPos > 0) {
                        preview.innerHTML = existingHtml.substring(0, insertPos + 6) + itemHtml + existingHtml.substring(insertPos + 6);
                    } else {
                        preview.innerHTML += itemHtml;
                    }
                    
                    loadedCount++;
                };
                reader.readAsDataURL(f);
            })(file, i);
        }
    }
}

function confirmDelete(id, title) {
    document.getElementById('delete_id').value = id;
    document.getElementById('deleteMessage').textContent = '确定要删除产品 "' + title + '" (ID: ' + id + ') 吗？此操作不可撤销。';
    document.getElementById('deleteModal').classList.add('show');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.remove('show');
}

document.querySelectorAll('.modal').forEach(function(modal) {
    modal.addEventListener('click', function(e) {
        if (e.target === this) closeModal(this.id);
    });
});

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeImageModal();
        closeModal('addModal');
        closeModal('editModal');
        closeModal('uploadModal');
        closeModal('deleteModal');
    }
    // 左右箭头键切换图片
    if (document.getElementById('imageModal').classList.contains('show')) {
        if (e.key === 'ArrowLeft') prevImage();
        if (e.key === 'ArrowRight') nextImage();
    }
});
</script>

<?php
$conn->close();
?>
</body>
</html>
