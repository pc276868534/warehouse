<?php
// =====================================================
// 件重尺（产品重量尺寸）展示与查询系统
// =====================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(60);

// ============ AJAX 搜索支持 ============
if (isset($_GET['ajax_search'])) {
    header('Content-Type: application/json; charset=utf-8');
    
    // 错误处理：捕获所有错误并返回JSON
    set_error_handler(function($errno, $errstr, $errfile, $errline) {
        echo json_encode([
            'error' => "错误: $errstr",
            'html' => '<tr><td colspan="20" style="text-align:center;padding:30px;color:#f44336;">服务器错误</td></tr>',
            'pagination' => '',
            'total_rows' => 0,
            'page' => 1,
            'total_pages' => 0,
            'show_action' => false,
            'search' => ''
        ]);
        exit;
    });
    
    // 不需要重新session_start（第5行已启动）
    $config = parse_ini_file('config.ini', true);
    $conn = new mysqli($config['database']['servername'], $config['database']['username'], $config['database']['password'], $config['database']['dbname']);
    $conn->set_charset("utf8mb4");
    
    // 检查权限
    $is_logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    $is_admin = isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'admin';
    
    // 调试：记录 session 信息
    $debug_session = [
        'admin_logged_in' => isset($_SESSION['admin_logged_in']) ? $_SESSION['admin_logged_in'] : 'not set',
        'admin_role' => isset($_SESSION['admin_role']) ? $_SESSION['admin_role'] : 'not set',
        'admin_id' => isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : 'not set',
    ];
    
    $operator_can_edit_shelf = isset($config['permissions']['operator_can_edit_shelf']) && ($config['permissions']['operator_can_edit_shelf'] === 'true' || $config['permissions']['operator_can_edit_shelf'] === true);
    $operator_can_export = isset($config['permissions']['operator_can_export']) && ($config['permissions']['operator_can_export'] === 'true' || $config['permissions']['operator_can_export'] === true);
    $show_action = $is_admin || ($is_logged_in && $operator_can_edit_shelf);
    
    // 加载包装选项（AJAX）
    $pkg_opts_ajax = [];
    $pkg_res = $conn->query("SELECT `name` FROM `packaging_options` ORDER BY `sort_order` ASC, `id` ASC");
    if ($pkg_res) {
        while ($pkg_r = $pkg_res->fetch_assoc()) {
            $pkg_opts_ajax[] = $pkg_r['name'];
        }
    }
    $packaging_options_json = json_encode($pkg_opts_ajax, JSON_UNESCAPED_UNICODE);
    
    $search = isset($_GET['search']) ? trim($conn->real_escape_string($_GET['search'])) : '';
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $per_page = 20;
    $offset = ($page - 1) * $per_page;
    
    // 高亮处理函数
    $highlight = $search;
    $highlight_text = function($text) use ($highlight) {
        if ($highlight === '') return htmlspecialchars($text);
        return preg_replace('/(' . preg_quote($highlight, '/') . ')/i', '<span class="highlight">$1</span>', htmlspecialchars($text));
    };
    
    // 搜索条件
    $where_clause = '';
    if ($search) {
        $where_clause = "WHERE (`Product_Title` LIKE '%$search%' 
                      OR `SKU_No` LIKE '%$search%' 
                      OR `Product_No` LIKE '%$search%' 
                      OR `Product_barcode` LIKE '%$search%'
                      OR `Product_ID` LIKE '%$search%'
                      OR `Shelf_Location` LIKE '%$search%')";
    }
    
    // 获取总数
    $count_sql = "SELECT COUNT(*) as total FROM `product_dimensions` $where_clause";
    $count_result = $conn->query($count_sql);
    $total_rows = $count_result->fetch_assoc()['total'];
    $total_pages = ceil($total_rows / $per_page);
    
    // 获取数据
    $sql = "SELECT * FROM `product_dimensions` $where_clause ORDER BY `ID` ASC LIMIT $per_page OFFSET $offset";
    $result = $conn->query($sql);
    
    $html = '';
    $upload_dir = 'pic/';
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            // 获取图片
            $images = [];
            $extensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
            $has_pic = false;
            $image_count = 0;
            for ($i = 1; $i <= 10; $i++) {
                foreach ($extensions as $ext) {
                    $path = $upload_dir . $row['ID'] . '_' . $i . '.' . $ext;
                    if (file_exists($path)) {
                        $images[] = ['index' => $i, 'path' => $path, 'ext' => $ext, 'name' => $row['ID'] . '_' . $i . '.' . $ext];
                        $has_pic = true;
                        $image_count++;
                        break;
                    }
                }
            }
            $images_json = json_encode($images);
            
            $html .= '<tr>';
            $html .= '<td>' . $row['ID'] . '</td>';
            $html .= '<td title="' . htmlspecialchars($row['Product_ID']) . '">' . $highlight_text($row['Product_ID']) . '</td>';
            $html .= '<td title="' . htmlspecialchars($row['Product_Title']) . '">' . $highlight_text($row['Product_Title']) . '</td>';
            $html .= '<td>' . $highlight_text($row['SKU_No']) . '</td>';
            $html .= '<td>' . $highlight_text($row['Product_No']) . '</td>';
            $html .= '<td>' . $highlight_text($row['Product_barcode']) . '</td>';
            $html .= '<td class="dimensions" title="' . number_format($row['Weight_kg'], 3) . ' kg"><span class="dimension-value">' . number_format($row['Weight_kg'], 3) . '</span></td>';
            $html .= '<td class="dimensions" title="' . number_format($row['Length_cm'], 2) . ' cm"><span class="dimension-value">' . number_format($row['Length_cm'], 2) . '</span></td>';
            $html .= '<td class="dimensions" title="' . number_format($row['Width_cm'], 2) . ' cm"><span class="dimension-value">' . number_format($row['Width_cm'], 2) . '</span></td>';
            $html .= '<td class="dimensions" title="' . number_format($row['Height_cm'], 2) . ' cm"><span class="dimension-value">' . number_format($row['Height_cm'], 2) . '</span></td>';
            $html .= '<td>' . htmlspecialchars($row['Packaging'] ?? '') . '</td>';
            $html .= '<td>' . ($row['Shelf_Location'] ? '<span class="shelf-location">' . $highlight_text($row['Shelf_Location']) . '</span>' : '-') . '</td>';
            
            // 图片列 - 使用data属性避免字符串转义问题
            $html .= '<td class="preview-cell">';
            if ($has_pic) {
                $title_attr = htmlspecialchars($row['Product_Title'], ENT_QUOTES, 'UTF-8');
                $images_attr = htmlspecialchars($images_json, ENT_QUOTES, 'UTF-8');
                $html .= '<button class="btn-preview" data-id="' . $row['ID'] . '" data-title="' . $title_attr . '" data-images="' . $images_attr . '">预览(' . $image_count . ')</button>';
            } else {
                $html .= '<span style="color:#999;">无图</span>';
            }
            $html .= '</td>';
            
            // 操作列 - 使用data属性避免字符串转义问题
            if ($show_action) {
                $html .= '<td class="action-cell">';
                $title_attr = htmlspecialchars($row['Product_Title'], ENT_QUOTES, 'UTF-8');
                if ($is_admin) {
                    $html .= '<button class="btn btn-edit" onclick="openEditModal(' . $row['ID'] . ')">编辑</button> ';
                    $html .= '<button class="btn btn-upload" data-id="' . $row['ID'] . '" data-title="' . $title_attr . '">上传图片</button> ';
                    $html .= '<button class="btn btn-delete" data-id="' . $row['ID'] . '" data-title="' . $title_attr . '">删除</button>';
                } else {
                    $shelf_attr = htmlspecialchars($row['Shelf_Location'], ENT_QUOTES, 'UTF-8');
                    $html .= '<button class="btn btn-edit" data-id="' . $row['ID'] . '" data-shelf="' . $shelf_attr . '">编辑货架</button>';
                }
                $html .= '</td>';
            }
            $html .= '</tr>';
        }
    } else {
        $colspan = $show_action ? 14 : 13;
        $html .= '<tr><td colspan="' . $colspan . '" class="empty-result">未找到相关产品记录</td></tr>';
    }
    
    // 生成分页 HTML
    $pagination = '';
    if ($total_pages > 1) {
        if ($page > 1) {
            $pagination .= '<a href="javascript:void(0)" onclick="goPage(1)">首页</a>';
            $pagination .= '<a href="javascript:void(0)" onclick="goPage(' . ($page - 1) . ')">上一页</a>';
        }
        for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++) {
            if ($i == $page) {
                $pagination .= '<span class="current">' . $i . '</span>';
            } else {
                $pagination .= '<a href="javascript:void(0)" onclick="goPage(' . $i . ')">' . $i . '</a>';
            }
        }
        if ($page < $total_pages) {
            $pagination .= '<a href="javascript:void(0)" onclick="goPage(' . ($page + 1) . ')">下一页</a>';
            $pagination .= '<a href="javascript:void(0)" onclick="goPage(' . $total_pages . ')">末页</a>';
        }
    }
    
    echo json_encode([
        'html' => $html,
        'pagination' => $pagination,
        'total_rows' => $total_rows,
        'page' => $page,
        'total_pages' => $total_pages,
        'show_action' => $show_action,
        'is_admin' => $is_admin,
        'debug_session' => $debug_session,
        'search' => $search,
        'packaging_options' => $pkg_opts_ajax,
        'error' => null
    ], JSON_UNESCAPED_UNICODE);
    $conn->close();
    exit;
}

// 引入数据库配置（必须在使用$config之前）
$config = parse_ini_file('config.ini', true);
$servername = $config['database']['servername'];
$username = $config['database']['username'];
$password = $config['database']['password'];
$dbname = $config['database']['dbname'];

// 检查登录状态（根据系统设置）
$require_login = isset($config['system']['require_login']) ? ($config['system']['require_login'] === true || $config['system']['require_login'] === 'true' || $config['system']['require_login'] === '1') : true;
if ($require_login && (!isset($_SESSION['admin_id']) || !isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true)) {
    header("Location: login.php");
    exit;
}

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

function getNextImageIndex($id, $upload_dir) {
    $images = getProductImages($id, $upload_dir);
    if (empty($images)) return 1;
    
    $used_indices = array_column($images, 'index');
    for ($i = 1; $i <= 10; $i++) {
        if (!in_array($i, $used_indices)) return $i;
    }
    return 1;
}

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

// ============ 用户状态 ============
$is_logged_in = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
$is_admin = $is_logged_in && $_SESSION['admin_role'] === 'admin';
$operator_can_export = isset($config['system']['operator_can_export']) ? ($config['system']['operator_can_export'] === true || $config['system']['operator_can_export'] === 'true' || $config['system']['operator_can_export'] === '1') : false;
$operator_can_edit_shelf = isset($config['system']['operator_can_edit_shelf']) ? ($config['system']['operator_can_edit_shelf'] === true || $config['system']['operator_can_edit_shelf'] === 'true' || $config['system']['operator_can_edit_shelf'] === '1') : true;
$current_user = $is_logged_in ? $_SESSION['admin_display_name'] : '';

// 处理操作
$message = '';
$message_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    // ============ 添加产品（仅管理员）============
    if ($action === 'add' && $is_admin) {
        $product_id = isset($_POST['product_id']) ? trim($_POST['product_id']) : '';
        $product_title = isset($_POST['product_title']) ? trim($_POST['product_title']) : '';
        $sku_no = isset($_POST['sku_no']) ? trim($_POST['sku_no']) : '';
        $product_no = isset($_POST['product_no']) ? trim($_POST['product_no']) : '';
        $barcode = isset($_POST['barcode']) ? trim($_POST['barcode']) : '';
        $weight = isset($_POST['weight']) ? floatval($_POST['weight']) : 0;
        $length = isset($_POST['length']) ? floatval($_POST['length']) : 0;
        $width = isset($_POST['width']) ? floatval($_POST['width']) : 0;
        $height = isset($_POST['height']) ? floatval($_POST['height']) : 0;
        $packaging = isset($_POST['packaging']) ? trim($_POST['packaging']) : '';
        $shelf_location = isset($_POST['shelf_location']) ? trim($_POST['shelf_location']) : '';
        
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
    
    // ============ 更新产品（管理员或操作员）============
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
        $packaging = isset($_POST['packaging']) ? trim($_POST['packaging']) : '';
        $shelf_location = isset($_POST['shelf_location']) ? trim($_POST['shelf_location']) : '';
        
        // 操作员无修改货架权限时，从数据库获取原值
        if (!$is_admin && !$operator_can_edit_shelf) {
            $shelf_sql = "SELECT Shelf_Location FROM product_dimensions WHERE ID = ?";
            $shelf_stmt = $conn->prepare($shelf_sql);
            $shelf_stmt->bind_param("i", $id);
            $shelf_stmt->execute();
            $shelf_result = $shelf_stmt->get_result();
            if ($shelf_row = $shelf_result->fetch_assoc()) {
                $shelf_location = $shelf_row['Shelf_Location'];
            }
            $shelf_stmt->close();
        }
        
        $update_sql = "UPDATE `product_dimensions` SET 
            `Product_ID` = ?, `Product_Title` = ?, `SKU_No` = ?, `Product_No` = ?, 
            `Product_barcode` = ?, `Weight_kg` = ?, `Length_cm` = ?, `Width_cm` = ?, 
            `Height_cm` = ?, `Packaging` = ?, `Shelf_Location` = ? WHERE `ID` = ?";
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
    
    // ============ 删除产品（管理员或操作员可删除图片）============
    elseif ($action === 'delete') {
        // 调试：记录权限状态和POST数据
        $debug_post_id = isset($_POST['id']) ? var_export($_POST['id'], true) : 'not set';
        $debug_log = "调试: is_admin=" . ($is_admin ? 'true' : 'false') . ", POST[id]=" . $debug_post_id;
        
        if (!$is_admin) {
            $message = "删除失败：权限不足。" . $debug_log;
            $message_type = 'error';
        } else {
            $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
            if ($id > 0) {
                deleteProductImages($id);
                
                $delete_sql = "DELETE FROM `product_dimensions` WHERE `ID` = ?";
                $stmt = $conn->prepare($delete_sql);
                $stmt->bind_param("i", $id);
                
                if ($stmt->execute()) {
                    $message = "产品删除成功";
                } else {
                    $message = "删除失败: " . $conn->error;
                    $message_type = 'error';
                }
                $stmt->close();
            } else {
                $message = "删除失败：无效的产品ID。" . $debug_log;
                $message_type = 'error';
            }
        }
    }
    
    // ============ 操作员更新货架（仅操作员）============
    elseif ($action === 'shelf_update' && !$is_admin) {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $shelf_location = isset($_POST['shelf_location']) ? trim($_POST['shelf_location']) : '';
        
        $update_sql = "UPDATE `product_dimensions` SET `Shelf_Location` = ? WHERE `ID` = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("si", $shelf_location, $id);
        
        if ($stmt->execute()) {
            $message = "货架位置更新成功";
        } else {
            $message = "更新失败";
            $message_type = 'error';
        }
        $stmt->close();
    }
    
    // ============ 删除单张图片（仅管理员）============
    elseif ($action === 'delete_image' && $is_admin) {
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
            $message = "图片不存在或无权限删除";
            $message_type = 'error';
        }
    } elseif ($action === 'delete_image' && !$is_admin) {
        $message = "删除失败：权限不足，只有管理员才能删除图片";
        $message_type = 'error';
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
    header('Content-Disposition: attachment; filename=产品件重尺_' . date('Ymd_His') . '.xls');
    
    $export_sql = "SELECT * FROM `product_dimensions` ORDER BY `ID` ASC";
    $export_result = $conn->query($export_sql);
    
    // HTML 格式 Excel（美化样式）
    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
    echo '<head>';
    echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
    echo '<style>
    .table-wrapper { overflow-x: auto; -webkit-overflow-scrolling: touch; }
    table { border-collapse: collapse; font-size: 12px; min-width: 800px; }
    th { background: #4472C4; color: white; font-weight: bold; padding: 8px 6px; border: 1px solid #2F5496; text-align: center; }
    td { padding: 6px; border: 1px solid #D9E1F2; vertical-align: middle; }
    tr:nth-child(even) { background: #F2F2F2; }
    tr:hover { background: #E2EFDA; }
    .num { text-align: right; }
    @media screen and (max-width: 768px) {
        body { margin: 10px; }
        .table-wrapper { margin: 0 -10px; padding: 0 10px; }
        table { font-size: 11px; }
    }
    </style>';
    echo '</head><body>';
    echo '<div class="table-wrapper">';
    echo '<table>';
    echo '<tr>
        <th>ID</th>
        <th>产品ID</th>
        <th>产品标题</th>
        <th>SKU编号</th>
        <th>产品编号</th>
        <th>条码</th>
        <th>重量(kg)</th>
        <th>长(cm)</th>
        <th>宽(cm)</th>
        <th>高(cm)</th>
        <th>包装</th>
        <th>货架位置</th>
    </tr>';
    
    while ($row = $export_result->fetch_assoc()) {
        echo '<tr>';
        echo '<td class="num">' . $row['ID'] . '</td>';
        echo '<td>' . htmlspecialchars($row['Product_ID']) . '</td>';
        echo '<td>' . htmlspecialchars($row['Product_Title']) . '</td>';
        echo '<td>' . htmlspecialchars($row['SKU_No']) . '</td>';
        echo '<td>' . htmlspecialchars($row['Product_No']) . '</td>';
        echo '<td>' . htmlspecialchars($row['Product_barcode']) . '</td>';
        echo '<td class="num">' . number_format($row['Weight_kg'], 3) . '</td>';
        echo '<td class="num">' . number_format($row['Length_cm'], 2) . '</td>';
        echo '<td class="num">' . number_format($row['Width_cm'], 2) . '</td>';
        echo '<td class="num">' . number_format($row['Height_cm'], 2) . '</td>';
        echo '<td>' . htmlspecialchars($row['Packaging']) . '</td>';
        echo '<td>' . htmlspecialchars($row['Shelf_Location']) . '</td>';
        echo '</tr>';
    }
    
    echo '</table></div></body></html>';
    
    $conn->close();
    exit;
}

// ============ 分页和搜索 ============
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// 使用GET方式获取搜索词
$search = isset($_GET['search']) ? trim($conn->real_escape_string($_GET['search'])) : '';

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
    <?php include 'css_module.php'; ?>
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
                    <a href="database.php" style="color:#ff9800;">📊数据管理</a>
                <?php endif; ?>
                <a href="logout.php">退出</a>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="toolbar">
            <?php if ($is_admin): ?>
            <button class="btn btn-add" onclick="openAddModal()">+ 添加产品</button>
            <?php endif; ?>
            <?php 
            $can_export = $is_logged_in && ($is_admin || $operator_can_export);
            if ($can_export): ?>
            <button class="btn btn-export" onclick="location.href='?export=excel<?php echo $search ? '&search='.urlencode($search) : ''; ?>'">导出Excel</button>
            <?php endif; ?>
            <form method="get" class="search-form" id="searchForm" onsubmit="event.preventDefault(); performAjaxSearch(1);">
                <input type="text" id="searchInput" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="" autocomplete="off">
                <input type="submit" value="搜索" onclick="event.preventDefault(); performAjaxSearch(1); return false;">
                <button type="button" class="btn btn-reset" onclick="var si=document.getElementById('searchInput');si.value='';si.focus();performAjaxSearch(1);">重置</button>
                <?php if (!$is_logged_in): ?>
                <a href="login.php"><button type="button" class="btn btn-add">登录</button></a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="message <?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <div class="table-wrapper">
    <table>
        <thead>
            <tr>
                <th style="width:45px;">ID</th>
                <th style="width:100px;">产品ID</th>
                <th style="min-width:180px;">产品标题</th>
                <th style="width:90px;">SKU编号</th>
                <th style="width:90px;">产品编号</th>
                <th style="width:110px;">条码</th>
                <th style="width:70px;text-align:center;">重量(kg)</th>
                <th style="width:60px;text-align:center;">长(cm)</th>
                <th style="width:60px;text-align:center;">宽(cm)</th>
                <th style="width:60px;text-align:center;">高(cm)</th>
                <th style="width:65px;">包装</th>
                <th style="width:85px;">货架位置</th>
                <th style="width:65px;text-align:center;">图片</th>
                <?php 
                // 操作列显示条件：管理员显示完整操作，或已登录操作员且有货架编辑权限
                $show_action = $is_admin || ($is_logged_in && $operator_can_edit_shelf);
                if ($show_action): ?>
                <th style="width:<?php echo $is_admin ? '150px' : '80px'; ?>;text-align:center;">操作</th>
                <?php endif; ?>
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
                    $images_json = json_encode($images);
                    
                    echo "<tr>";
                    echo "<td>" . $row["ID"] . "</td>";
                    echo "<td>" . $highlight_text($row["Product_ID"]) . "</td>";
                    echo "<td class='title-cell'>" . $highlight_text($row["Product_Title"]) . "</td>";
                    echo "<td>" . $highlight_text($row["SKU_No"]) . "</td>";
                    echo "<td>" . $highlight_text($row["Product_No"]) . "</td>";
                    echo "<td>" . $highlight_text($row["Product_barcode"]) . "</td>";
                    echo "<td class='dimensions' style='text-align:center;'>" . number_format($row["Weight_kg"], 3) . "</td>";
                    echo "<td class='dimensions' style='text-align:center;'>" . number_format($row["Length_cm"], 2) . "</td>";
                    echo "<td class='dimensions' style='text-align:center;'>" . number_format($row["Width_cm"], 2) . "</td>";
                    echo "<td class='dimensions' style='text-align:center;'>" . number_format($row["Height_cm"], 2) . "</td>";
                    echo "<td>" . htmlspecialchars($row["Packaging"] ?? '') . "</td>";
                    echo "<td>" . ($row["Shelf_Location"] ? "<span class='shelf-location'>" . $highlight_text($row["Shelf_Location"]) . "</span>" : "-") . "</td>";
                    echo "<td class='preview-cell'>";
                    if ($has_pic) {
                        $title_attr = htmlspecialchars($row["Product_Title"], ENT_QUOTES, 'UTF-8');
                        $images_attr = htmlspecialchars($images_json, ENT_QUOTES, 'UTF-8');
                        echo "<button class='btn-preview' data-id='" . $row["ID"] . "' data-title='" . $title_attr . "' data-images='" . $images_attr . "'>预览(" . $image_count . ")</button>";
                    } else {
                        echo "<span style='color:#999;'>无图</span>";
                    }
                    echo "</td>";
                    if ($show_action) {
                        echo "<td class='action-cell'>";
                        $title_attr = htmlspecialchars($row["Product_Title"], ENT_QUOTES, 'UTF-8');
                        if ($is_admin) {
                            echo "<button class='btn btn-edit' onclick='openEditModal(" . $row["ID"] . ")'>编辑</button> ";
                            echo "<button class='btn btn-upload' data-id='" . $row["ID"] . "' data-title='" . $title_attr . "'>上传图片</button> ";
                            echo "<button class='btn btn-delete' data-id='" . $row["ID"] . "' data-title='" . $title_attr . "'>删除</button>";
                        } else {
                            $shelf_attr = htmlspecialchars($row["Shelf_Location"], ENT_QUOTES, 'UTF-8');
                            echo "<button class='btn btn-edit' data-id='" . $row["ID"] . "' data-shelf='" . $shelf_attr . "'>编辑货架</button>";
                        }
                        echo "</td>";
                    }
                    echo "</tr>";
                }
            } else {
                // 列数：ID、产品ID、产品标题、SKU编号、产品编号、条码、重量、长度、宽度、高度、包装、货架位置、图片、操作 = 13或14列
                $colspan = $show_action ? 14 : 13;
                echo "<tr><td colspan='$colspan' class='empty-result'>未找到相关产品记录</td></tr>";
            }
            ?>
        </tbody>
    </table>
    </div>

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
                    <label>货架位置 <?php if (!$is_admin && !$operator_can_edit_shelf) echo '<span style="color:#999;font-size:12px;">(无权限修改)</span>'; ?></label>
                    <input type="text" name="shelf_location" id="edit_shelf_location" placeholder="如: A-01-03" <?php if (!$is_admin && !$operator_can_edit_shelf) echo 'readonly class="readonly"'; ?>>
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
                <button type="submit" class="btn btn-confirm-upload">上传</button>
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
                <button type="submit" class="btn btn-confirm-delete">确认删除</button>
            </div>
        </form>
    </div>
</div>

<!-- 操作员编辑货架模态窗口 -->
<div id="shelfEditModal" class="modal">
    <div class="modal-content" style="width:350px;">
        <h3>编辑货架位置</h3>
        <form method="post">
            <input type="hidden" name="action" value="shelf_update">
            <input type="hidden" name="id" id="shelf_edit_id">
            <div class="form-group">
                <label>货架位置</label>
                <input type="text" name="shelf_location" id="shelf_edit_location" placeholder="如: A-01-03" required>
            </div>
            <div class="modal-buttons">
                <button type="button" class="btn btn-reset" onclick="closeModal('shelfEditModal')">取消</button>
                <button type="submit" class="btn btn-add">保存</button>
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
    
    if (!document.getElementById('previewImg')) {
        container.innerHTML = '<img id="previewImg" src="" alt="产品图片">';
    }
    previewImg = document.getElementById('previewImg');
    
    currentImages = images;
    currentImageIndex = 0;
    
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
            var errorDiv = document.createElement('div');
            errorDiv.className = 'modal-error';
            errorDiv.textContent = '图片加载失败: ' + images[currentImageIndex].path;
            container.innerHTML = '';
            container.appendChild(errorDiv);
        };
        previewImg.onload = function() {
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
        
        if (!document.getElementById('previewImg')) {
            var newImg = document.createElement('img');
            newImg.id = 'previewImg';
            newImg.alt = '产品图片';
            container.innerHTML = '';
            container.appendChild(newImg);
        }
        previewImg = document.getElementById('previewImg');
        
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

document.getElementById('previewContainer').addEventListener('wheel', function(e) {
    e.preventDefault();
    var delta = e.deltaY > 0 ? -0.1 : 0.1;
    currentScale = Math.max(0.2, Math.min(10, currentScale + delta));
    if (previewImg) {
        previewImg.style.transform = 'translate(' + imgX + 'px, ' + imgY + 'px) scale(' + currentScale + ')';
    }
});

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
            // 先检查下拉中是否有对应选项
            var foundPkg = false;
            for (var oi = 0; oi < pkgSelect.options.length; oi++) {
                if (pkgSelect.options[oi].value === pkgVal) {
                    pkgSelect.selectedIndex = oi;
                    foundPkg = true;
                    break;
                }
            }
            if (!foundPkg && pkgVal) {
                // 如果数据库中的值不在下拉选项中，添加一个临时选项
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
    
    var imgContainer = document.getElementById('editExistingImages');
    imgContainer.innerHTML = '<h5>已有图片</h5><div class="image-grid" id="editImageGrid"><span style="color:#666;">加载中...</span></div>';
    document.getElementById('editImageCount').textContent = '';
    
    document.getElementById('editModal').classList.add('show');
    loadExistingImagesForEdit(id);
}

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
    
    var container = document.getElementById('existingImages');
    container.innerHTML = '<h5>已有图片</h5><div class="image-grid" id="imageGrid"><span style="color:#666;">加载中...</span></div>';
    document.getElementById('uploadModal').classList.add('show');
    
    loadExistingImages(id);
}

function loadExistingImages(id) {
    fetch('get_images.php?id=' + id)
        .then(function(response) { return response.json(); })
        .then(function(images) { renderImageGrid(images, id); })
        .catch(function() { 
            renderImageGrid([], id);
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
                loadExistingImagesForEdit(productId);
            } else {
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
                    
                    var existingHtml = preview.innerHTML;
                    var insertPos = existingHtml.indexOf('</div>', existingHtml.indexOf('</div>') + 1);
                    if (insertPos > 0) {
                        preview.innerHTML = existingHtml.substring(0, insertPos + 6) + itemHtml + existingHtml.substring(insertPos + 6);
                    } else {
                        preview.innerHTML += itemHtml;
                    }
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

function openShelfEditModal(id, currentLocation) {
    document.getElementById('shelf_edit_id').value = id;
    document.getElementById('shelf_edit_location').value = currentLocation || '';
    document.getElementById('shelfEditModal').classList.add('show');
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
        closeModal('shelfEditModal');
    }
    if (document.getElementById('imageModal').classList.contains('show')) {
        if (e.key === 'ArrowLeft') prevImage();
        if (e.key === 'ArrowRight') nextImage();
    }
});

// ============ 实时模糊搜索（AJAX）============
var searchTimer = null;
var searchInput = document.getElementById('searchInput');
var currentSearch = '';
var currentPage = 1;

function performAjaxSearch(page) {
    var keyword = searchInput ? searchInput.value.trim() : '';
    currentSearch = keyword;
    currentPage = page || 1;
    
    // 显示加载状态
    var tbody = document.querySelector('table tbody');
    var originalContent = tbody ? tbody.innerHTML : '';
    if (tbody) {
        tbody.innerHTML = '<tr><td colspan="20" style="text-align:center;padding:30px;color:#666;">搜索中...</td></tr>';
    }
    
    var url = 'index.php?ajax_search=1&search=' + encodeURIComponent(keyword) + '&page=' + currentPage;
    
    fetch(url)
        .then(function(response) {
            if (!response.ok) {
                throw new Error('网络响应异常: ' + response.status);
            }
            return response.text();
        })
        .then(function(text) {
            try {
                var data = JSON.parse(text);
                
                // 检查是否有错误
                if (data.error) {
                    throw new Error(data.error);
                }
                
                // 更新表格
                var tbody = document.querySelector('table tbody');
                if (tbody) {
                    tbody.innerHTML = data.html;
                }
                
                // 更新分页
                var paginationDiv = document.querySelector('.pagination');
                if (paginationDiv) {
                    paginationDiv.innerHTML = data.pagination;
                }
                
                // 更新统计（保留HTML结构）
                var statsDiv = document.querySelector('.stats');
                if (statsDiv) {
                    var searchInfo = data.search ? ' | 搜索: <strong>' + escapeHtml(data.search) + '</strong>' : '';
                    statsDiv.innerHTML = '共 <strong>' + data.total_rows + '</strong> 条记录' + searchInfo;
                }
                
                // 调试信息
                console.log('AJAX搜索结果:', data);
                console.log('Session调试:', data.debug_session);
                
                // 更新URL（不刷新）
                var newUrl = 'index.php' + (keyword ? '?search=' + encodeURIComponent(keyword) + '&page=' + currentPage : '?page=' + currentPage);
                history.replaceState(null, '', newUrl);
                
            } catch (e) {
                console.error('JSON解析错误:', e, text);
                if (tbody) {
                    tbody.innerHTML = '<tr><td colspan="20" style="text-align:center;padding:30px;color:#f44336;">搜索失败: ' + e.message + '</td></tr>';
                }
            }
        })
        .catch(function(error) {
            console.error('搜索请求失败:', error);
            if (tbody) {
                tbody.innerHTML = '<tr><td colspan="20" style="text-align:center;padding:30px;color:#f44336;">请求失败: ' + error.message + '</td></tr>';
            }
        });
}

// HTML转义函数
function escapeHtml(text) {
    var div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function goPage(page) {
    performAjaxSearch(page);
}

// 事件委托：处理按钮点击（使用data属性方式，避免内联onclick字符串转义问题）
document.addEventListener('click', function(e) {
    var target = e.target;
    
    // 图片预览按钮
    if (target.classList.contains('btn-preview')) {
        var id = parseInt(target.dataset.id);
        var title = target.dataset.title || '';
        var imagesJson = target.dataset.images || '[]';
        try {
            var images = JSON.parse(imagesJson);
            previewImages(id, title, images);
        } catch(err) {
            console.error('图片预览解析失败:', err);
        }
        return;
    }
    
    // 上传图片按钮
    if (target.classList.contains('btn-upload')) {
        var id = parseInt(target.dataset.id);
        var title = target.dataset.title || '';
        openUploadModal(id, title);
        return;
    }
    
    // 删除按钮 - 需要检查data-id是否存在
    if (target.classList.contains('btn-delete') && target.dataset.id !== undefined) {
        var id = parseInt(target.dataset.id);
        var title = target.dataset.title || '';
        console.log('删除按钮点击: id=' + id + ', title=' + title);
        console.log('dataset:', target.dataset);
        if (id > 0) {
            confirmDelete(id, title);
        } else {
            alert('错误：无法获取产品ID！\n请刷新页面后重试。\n如果问题持续存在，请检查是否以管理员身份登录。');
        }
        return;
    }
    
    // 编辑货架按钮
    if (target.classList.contains('btn-edit') && target.dataset.id) {
        var id = parseInt(target.dataset.id);
        var shelf = target.dataset.shelf || '';
        openShelfEditModal(id, shelf);
        return;
    }
});

if (searchInput) {
    // 实时搜索：输入时自动搜索（500ms防抖）
    searchInput.addEventListener('input', function() {
        // 清除之前的计时器
        if (searchTimer) {
            clearTimeout(searchTimer);
        }
        
        // 防抖：500ms后执行搜索
        searchTimer = setTimeout(function() {
            performAjaxSearch(1);
        }, 500);
    });
    
    // 回车键立即搜索
    searchInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            if (searchTimer) {
                clearTimeout(searchTimer);
            }
            performAjaxSearch(1);
            e.preventDefault();
        }
    });
    
    // 页面加载时：如果有搜索参数，执行AJAX搜索同步状态
    var urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('search') && urlParams.get('search') !== '') {
        // 延迟执行，确保DOM完全加载
        setTimeout(function() {
            performAjaxSearch(parseInt(urlParams.get('page')) || 1);
        }, 100);
    }
}
</script>

<?php
$conn->close();
?>
</body>
</html>
