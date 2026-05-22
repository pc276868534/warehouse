<?php
// =====================================================
// 数据管理页面 - 仅限管理员
// =====================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(120);

// ============ 权限检查 ============
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php?redirect=database.php');
    exit;
}

if (!isset($_SESSION['admin_role']) || $_SESSION['admin_role'] !== 'admin') {
    die('权限不足，仅管理员可访问此页面');
}

$config = parse_ini_file('config.ini', true);
$conn = new mysqli($config['database']['servername'], $config['database']['username'], $config['database']['password'], $config['database']['dbname']);
$conn->set_charset("utf8mb4");

$current_user = $_SESSION['admin_username'];
$message = '';
$message_type = '';

// ============ 处理单条记录的函数 ============
function processRecord($content, $conn, &$update_count, &$not_found, &$errors, &$results, &$debug_info) {
    $content = trim($content);
    if (empty($content)) return;
    
    // 提取条码/货品ID - 这就是要用来在 Product_barcode 字段中匹配的值
    $match_id = '';
    
    // 匹配 "货品ID: [xxx]" 或 "产品ID: [xxx]" 格式
    if (preg_match('/(?:货品ID|产品ID)[:：\s]*\[?\s*(\d+)\s*\]?/i', $content, $m)) {
        $match_id = $m[1];
    }
    // 兼容纯条码格式
    elseif (preg_match('/(?:条码|barcode|EAN)[:：\s]*\[?\s*(\d{8,20})\s*\]?\s*$/im', $content, $m)) {
        $match_id = $m[1];
    }
    // 纯数字开头（13位及以上视为条码）
    elseif (preg_match('/^(\d{10,20})[\s,，]/', $content, $m)) {
        $match_id = $m[1];
    }
    
    // 提取件重尺
    $length = 0; $width = 0; $height = 0; $weight = 0;
    
    if (preg_match('/长\s*\[\s*(\d+(?:\.\d+)?)\s*\]\s*mm/i', $content, $m)) {
        $length = floatval($m[1]);
    }
    if (preg_match('/宽\s*\[\s*(\d+(?:\.\d+)?)\s*\]\s*mm/i', $content, $m)) {
        $width = floatval($m[1]);
    }
    if (preg_match('/高\s*\[\s*(\d+(?:\.\d+)?)\s*\]\s*mm/i', $content, $m)) {
        $height = floatval($m[1]);
    }
    if (preg_match('/重量\s*\[\s*(\d+(?:\.\d+)?)\s*\]\s*g/i', $content, $m)) {
        $weight = floatval($m[1]);
    }
    // 备用重量格式
    if ($weight == 0 && preg_match('/重量[：:]\s*\[?\s*(\d+(?:\.\d+)?)\s*\]?\s*g/i', $content, $m)) {
        $weight = floatval($m[1]);
    }
    
    $debug_info[] = [
        'line' => mb_substr($content, 0, 80),
        'match_id' => $match_id,
        'length' => $length,
        'width' => $width,
        'height' => $height,
        'weight' => $weight,
    ];
    
    // 用 match_id 在 Product_barcode 字段中匹配查找并更新
    if (!empty($match_id) && ($length > 0 || $width > 0 || $height > 0 || $weight > 0)) {
        $length_cm = $length / 10;
        $width_cm = $width / 10;
        $height_cm = $height / 10;
        $weight_kg = $weight / 1000;
        
        $id_esc = $conn->real_escape_string($match_id);
        // 用 Product_barcode 字段匹配
        $check = $conn->query("SELECT ID, Product_ID, Product_barcode FROM product_dimensions WHERE Product_barcode = '$id_esc' LIMIT 1");
        
        if ($check && $check->num_rows > 0) {
            $row = $check->fetch_assoc();
            $sql = "UPDATE product_dimensions SET 
                Length_cm = $length_cm,
                Width_cm = $width_cm,
                Height_cm = $height_cm,
                Weight_kg = $weight_kg,
                Update_Time = NOW()
                WHERE ID = " . (int)$row['ID'];
            
            if ($conn->query($sql)) {
                $update_count++;
                $results[] = [
                    'match_id' => $match_id,
                    'status' => 'success',
                    'length' => $length_cm,
                    'width' => $width_cm,
                    'height' => $height_cm,
                    'weight' => $weight_kg
                ];
            } else {
                $errors[] = "$match_id: 更新失败 - " . $conn->error;
            }
        } else {
            $not_found[] = $match_id;
        }
    }
}

// ============ 处理批量导入 ============
if (isset($_POST['import_submit'])) {
    if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['import_file']['tmp_name'];
        $filename = $_FILES['import_file']['name'];
        
        // 检查文件扩展名
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'xlsx', 'xls'])) {
            $message = '请上传 CSV 或 Excel 文件';
            $message_type = 'error';
        } else {
            $import_count = 0;
            $update_count = 0;
            $error_count = 0;
            $errors = [];
            
            if ($ext === 'csv') {
                // 解析CSV
                $content = file_get_contents($file);
                $content = str_replace("\r\n", "\n", $content);
                $content = str_replace("\r", "\n", $content);
                $lines = explode("\n", $content);
                
                $header = null;
                foreach ($lines as $line) {
                    $line = trim($line);
                    if (empty($line)) continue;
                    
                    // 解析CSV行
                    $data = str_getcsv($line);
                    
                    if ($header === null) {
                        $header = array_map('trim', $data);
                        // 标准化表头
                        $header = array_map(function($h) {
                            $h = strtolower($h);
                            $h = str_replace([' ', '　', '(', ')', '（', '）'], '', $h);
                            return $h;
                        }, $header);
                        continue;
                    }
                    
                    $row = array_combine($header, $data);
                    if (!$row) continue;
                    
                    // 获取各字段值
                    $product_id = isset($row['product_id']) ? trim($row['product_id']) : '';
                    $product_title = isset($row['product_title']) ? trim($row['product_title']) : '';
                    $sku_no = isset($row['sku_no']) ? trim($row['sku_no']) : '';
                    $product_no = isset($row['product_no']) ? trim($row['product_no']) : '';
                    $barcode = isset($row['product_barcode']) ? trim($row['product_barcode']) : '';
                    $weight = isset($row['weight_kg']) ? floatval($row['weight_kg']) : 0;
                    $length = isset($row['length_cm']) ? floatval($row['length_cm']) : 0;
                    $width = isset($row['width_cm']) ? floatval($row['width_cm']) : 0;
                    $height = isset($row['height_cm']) ? floatval($row['height_cm']) : 0;
                    $packaging = isset($row['packaging']) ? trim($row['packaging']) : '';
                    $shelf = isset($row['shelf_location']) ? trim($row['shelf_location']) : '';
                    
                    if (empty($product_id)) {
                        $error_count++;
                        $errors[] = "产品ID为空，跳过";
                        continue;
                    }
                    
                    // 检查是否已存在
                    $check = $conn->query("SELECT ID FROM product_dimensions WHERE Product_ID = '" . $conn->real_escape_string($product_id) . "'");
                    if ($check && $check->num_rows > 0) {
                        // 更新
                        $sql = "UPDATE product_dimensions SET 
                            Product_Title = '" . $conn->real_escape_string($product_title) . "',
                            SKU_No = '" . $conn->real_escape_string($sku_no) . "',
                            Product_No = '" . $conn->real_escape_string($product_no) . "',
                            Product_barcode = '" . $conn->real_escape_string($barcode) . "',
                            Weight_kg = $weight,
                            Length_cm = $length,
                            Width_cm = $width,
                            Height_cm = $height,
                            Packaging = '" . $conn->real_escape_string($packaging) . "',
                            Shelf_Location = '" . $conn->real_escape_string($shelf) . "',
                            Update_Time = NOW()
                            WHERE Product_ID = '" . $conn->real_escape_string($product_id) . "'";
                        if ($conn->query($sql)) {
                            $update_count++;
                        } else {
                            $error_count++;
                            $errors[] = "更新 $product_id 失败";
                        }
                    } else {
                        // 新增
                        $sql = "INSERT INTO product_dimensions 
                            (Product_ID, Product_Title, SKU_No, Product_No, Product_barcode, Weight_kg, Length_cm, Width_cm, Height_cm, Packaging, Shelf_Location)
                            VALUES (
                            '" . $conn->real_escape_string($product_id) . "',
                            '" . $conn->real_escape_string($product_title) . "',
                            '" . $conn->real_escape_string($sku_no) . "',
                            '" . $conn->real_escape_string($product_no) . "',
                            '" . $conn->real_escape_string($barcode) . "',
                            $weight, $length, $width, $height,
                            '" . $conn->real_escape_string($packaging) . "',
                            '" . $conn->real_escape_string($shelf) . "')";
                        if ($conn->query($sql)) {
                            $import_count++;
                        } else {
                            $error_count++;
                            $errors[] = "导入 $product_id 失败";
                        }
                    }
                }
            } else {
                // Excel文件处理需要PHPExcel或simplexml
                $message = 'Excel文件导入暂仅支持CSV格式，请将Excel另存为CSV后重试';
                $message_type = 'warning';
            }
            
            if ($import_count > 0 || $update_count > 0) {
                $message = "导入完成：新增 $import_count 条，更新 $update_count 条";
                if ($error_count > 0) {
                    $message .= "，失败 $error_count 条";
                }
                $message_type = 'success';
            } elseif ($error_count > 0) {
                $message = "导入失败：$error_count 条错误";
                $message_type = 'error';
            }
        }
    } else {
        $message = '请选择要导入的文件';
        $message_type = 'error';
    }
}

// ============ 处理批量更新件重尺 ============
$update_report = '';
if (isset($_POST['batch_update_submit'])) {
    $text_content = isset($_POST['update_text']) ? trim($_POST['update_text']) : '';
    
    if (empty($text_content)) {
        $message = '请输入要更新的数据';
        $message_type = 'error';
    } else {
        // 正则表达式提取数据
        // 格式1: 货品ID: [xxx] ... 尺寸: 长[xxx]mm × 宽[xxx]mm × 高[xxx]mm 重量: [xxx]g
        // 格式2: 产品ID: xxx 或 Product_ID: xxx
        
        $update_count = 0;
        $not_found = [];
        $errors = [];
        $results = [];
        $debug_info = []; // 调试信息
        
        // 逐行处理，但合并连续的非空行
        $lines = explode("\n", $text_content);
        $buffer = ''; // 缓冲区存储合并的内容
        
        foreach ($lines as $line) {
            $line = trim($line);
            
            // 如果是空行，处理缓冲区的内容，然后清空
            if (empty($line)) {
                if (!empty($buffer)) {
                    // 处理缓冲区内容
                    processRecord($buffer, $conn, $update_count, $not_found, $errors, $results, $debug_info);
                    $buffer = '';
                }
                continue;
            }
            
            // 非空行，添加到缓冲区
            $buffer .= ' ' . $line;
        }
        
        // 处理最后缓冲区的内容
        if (!empty($buffer)) {
            processRecord($buffer, $conn, $update_count, $not_found, $errors, $results, $debug_info);
        }
        
        // 生成更新报告
        ob_start();
        ?>
        <div style="background:#f5f5f5;border:1px solid #ddd;padding:15px;margin-top:15px;border-radius:5px;max-height:500px;overflow-y:auto;">
            <h4 style="margin:0 0 15px 0;color:#333;">批量更新报告</h4>
            <p style="margin:5px 0;"><strong>成功更新:</strong> <?php echo $update_count; ?> 条</p>
            <p style="margin:5px 0;"><strong>未找到:</strong> <?php echo count($not_found); ?> 条</p>
            <p style="margin:5px 0;"><strong>更新失败:</strong> <?php echo count($errors); ?> 条</p>
            
            <?php if (count($not_found) > 0): ?>
            <div style="margin-top:15px;">
                <strong>未找到的条码(Product_barcode):</strong>
                <div style="font-family:monospace;font-size:12px;margin-top:5px;padding:10px;background:#fff;border:1px solid #eee;">
                    <?php echo implode(', ', $not_found); ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (count($errors) > 0): ?>
            <div style="margin-top:15px;">
                <strong>更新失败的记录:</strong>
                <div style="font-family:monospace;font-size:12px;margin-top:5px;padding:10px;background:#fff;border:1px solid #eee;color:#f44336;">
                    <?php foreach ($errors as $err): ?>
                    <div><?php echo htmlspecialchars($err); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (count($results) > 0): ?>
            <div style="margin-top:15px;">
                <strong>成功更新的记录（按条码Product_barcode匹配）:</strong>
                <table style="width:100%;border-collapse:collapse;margin-top:5px;font-size:12px;">
                    <tr style="background:#e8f5e9;">
                        <th style="padding:8px;border:1px solid #ddd;text-align:left;">条码(货品ID)</th>
                        <th style="padding:8px;border:1px solid #ddd;text-align:center;">长(cm)</th>
                        <th style="padding:8px;border:1px solid #ddd;text-align:center;">宽(cm)</th>
                        <th style="padding:8px;border:1px solid #ddd;text-align:center;">高(cm)</th>
                        <th style="padding:8px;border:1px solid #ddd;text-align:center;">重量(kg)</th>
                    </tr>
                    <?php foreach ($results as $r): ?>
                    <tr>
                        <td style="padding:6px;border:1px solid #ddd;"><?php echo htmlspecialchars($r['match_id']); ?></td>
                        <td style="padding:6px;border:1px solid #ddd;text-align:center;"><?php echo $r['length']; ?></td>
                        <td style="padding:6px;border:1px solid #ddd;text-align:center;"><?php echo $r['width']; ?></td>
                        <td style="padding:6px;border:1px solid #ddd;text-align:center;"><?php echo $r['height']; ?></td>
                        <td style="padding:6px;border:1px solid #ddd;text-align:center;"><?php echo $r['weight']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <?php endif; ?>
            
            <?php if (count($debug_info) > 0): ?>
            <div style="margin-top:15px;">
                <strong>解析调试信息:</strong>
                <table style="width:100%;border-collapse:collapse;margin-top:5px;font-size:11px;">
                    <tr style="background:#e3f2fd;">
                        <th style="padding:6px;border:1px solid #ddd;text-align:left;">原始内容</th>
                        <th style="padding:6px;border:1px solid #ddd;text-align:center;">提取的ID(用于匹配条码)</th>
                        <th style="padding:6px;border:1px solid #ddd;text-align:center;">长(mm)</th>
                        <th style="padding:6px;border:1px solid #ddd;text-align:center;">宽(mm)</th>
                        <th style="padding:6px;border:1px solid #ddd;text-align:center;">高(mm)</th>
                        <th style="padding:6px;border:1px solid #ddd;text-align:center;">重量(g)</th>
                    </tr>
                    <?php foreach ($debug_info as $d): ?>
                    <tr style="background:#fff;">
                        <td style="padding:4px 6px;border:1px solid #ddd;font-family:monospace;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?php echo htmlspecialchars($d['line']); ?>">
                            <?php echo htmlspecialchars($d['line']); ?>
                        </td>
                        <td style="padding:4px;border:1px solid #ddd;text-align:center;color:<?php echo $d['match_id'] ? '#4caf50' : '#f44336'; ?>;font-weight:bold;">
                            <?php echo $d['match_id'] ?: '<span style="color:#f44336">未提取</span>'; ?>
                        </td>
                        <td style="padding:4px;border:1px solid #ddd;text-align:center;"><?php echo $d['length'] ?: '-'; ?></td>
                        <td style="padding:4px;border:1px solid #ddd;text-align:center;"><?php echo $d['width'] ?: '-'; ?></td>
                        <td style="padding:4px;border:1px solid #ddd;text-align:center;"><?php echo $d['height'] ?: '-'; ?></td>
                        <td style="padding:4px;border:1px solid #ddd;text-align:center;color:<?php echo $d['weight'] > 0 ? '#4caf50' : '#999'; ?>;"><?php echo $d['weight'] ?: '-'; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <?php endif; ?>
            
            <div style="margin-top:15px;text-align:center;">
                <button onclick="this.parentElement.parentElement.remove()" style="padding:8px 20px;cursor:pointer;">关闭报告</button>
            </div>
        </div>
        <?php
        $update_report = ob_get_clean();
        
        if ($update_count > 0) {
            $message = "批量更新完成：成功更新 $update_count 条数据";
            $message_type = 'success';
        } else {
            $message = '未找到可更新的数据，请检查输入格式（见下方调试信息）';
            $message_type = 'warning';
        }
    }
}

// ============ 处理包装选项管理 ============
if (isset($_POST['pkg_action'])) {
    $pkg_action = $_POST['pkg_action'];
    
    // 新增包装选项
    if ($pkg_action === 'add' && isset($_POST['pkg_name'])) {
        $pkg_name = trim($_POST['pkg_name']);
        if (!empty($pkg_name)) {
            $sort_order = isset($_POST['pkg_sort']) ? intval($_POST['pkg_sort']) : 0;
            $stmt = $conn->prepare("INSERT IGNORE INTO `packaging_options` (`name`, `sort_order`) VALUES (?, ?)");
            $stmt->bind_param("si", $pkg_name, $sort_order);
            if ($stmt->execute()) {
                $message = "包装选项 \"$pkg_name\" 添加成功";
                $message_type = 'success';
            } else {
                $message = "添加失败：" . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
    // 编辑包装选项
    elseif ($pkg_action === 'edit' && isset($_POST['pkg_id'])) {
        $pkg_id = intval($_POST['pkg_id']);
        $new_name = isset($_POST['pkg_name']) ? trim($_POST['pkg_name']) : '';
        $new_sort = isset($_POST['pkg_sort']) ? intval($_POST['pkg_sort']) : 0;
        if (!empty($new_name) && $pkg_id > 0) {
            $stmt = $conn->prepare("UPDATE `packaging_options` SET `name`=?, `sort_order`=? WHERE `id`=?");
            $stmt->bind_param("sii", $new_name, $new_sort, $pkg_id);
            if ($stmt->execute()) {
                $message = "包装选项更新成功";
                $message_type = 'success';
            } else {
                $message = "更新失败：" . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
    // 删除包装选项
    elseif ($pkg_action === 'delete' && isset($_POST['pkg_id'])) {
        $pkg_id = intval($_POST['pkg_id']);
        if ($pkg_id > 0) {
            $stmt = $conn->prepare("DELETE FROM `packaging_options` WHERE `id`=?");
            $stmt->bind_param("i", $pkg_id);
            if ($stmt->execute()) {
                $message = "包装选项删除成功";
                $message_type = 'success';
            } else {
                $message = "删除失败：" . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
    }
}

// 查询所有包装选项（用于管理列表）
$all_pkg_options = [];
$pkg_list = $conn->query("SELECT * FROM `packaging_options` ORDER BY `sort_order` ASC, `id` ASC");
if ($pkg_list) {
    while ($pkg_row = $pkg_list->fetch_assoc()) {
        $all_pkg_options[] = $pkg_row;
    }
}

// ============ 下载导入模板 ============
if (isset($_GET['download_template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=product_import_template.csv');
    
    // 输出BOM让Excel正确识别UTF-8
    echo "\xEF\xBB\xBF";
    
    // 输出表头
    echo "Product_ID,Product_Title,SKU_No,Product_No,Product_barcode,Weight_kg,Length_cm,Width_cm,Height_cm,Packaging,Shelf_Location\n";
    
    // 输出示例行
    echo "P0012345678901,示例产品标题,SKU-001,PN-001,6901234567890,0.500,25.50,15.00,8.00,纸箱,A-01-03\n";
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>数据管理 - 件重尺管理系统</title>
    <link rel="stylesheet" href="css_module.php">
    <style>
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 24px; }
        .header-row { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .header-nav { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
        .header-nav a { color: white; text-decoration: none; padding: 8px 15px; background: rgba(255,255,255,0.2); border-radius: 5px; transition: background 0.3s; }
        .header-nav a:hover { background: rgba(255,255,255,0.3); }
        .pkg-toggle { color: white; text-decoration: none; padding: 8px 15px; background: rgba(255,255,255,0.25); border-radius: 5px; cursor: pointer; border: none; font-size: 14px; font-family: inherit; transition: background 0.3s; }
        .pkg-toggle:hover { background: rgba(255,255,255,0.4); }
        .pkg-panel { display: none; margin-top: 15px; background: rgba(255,255,255,0.95); color: #333; padding: 20px; border-radius: 8px; max-height: 500px; overflow-y: auto; }
        .pkg-panel.show { display: block; }
        .pkg-panel h3 { margin: 0 0 15px 0; color: #333; font-size: 16px; border-bottom: 2px solid #667eea; padding-bottom: 8px; }
        .pkg-panel table { font-size: 12px; }
        .pkg-panel th { background: #667eea; color: white; }
        .btn-sm { padding: 4px 10px; font-size: 12px; border: none; border-radius: 4px; cursor: pointer; color: white; }
        .btn-sm-add { background: #4CAF50; }
        .btn-sm-add:hover { background: #45a049; }
        .btn-sm-edit { background: #2196F3; }
        .btn-sm-edit:hover { background: #1976D2; }
        .btn-sm-del { background: #f44336; }
        .btn-sm-del:hover { background: #d32f2f; }
        
        .card { background: white; border-radius: 10px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .card h2 { margin: 0 0 20px 0; color: #333; font-size: 18px; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        .card h3 { margin: 20px 0 15px 0; color: #555; font-size: 16px; }
        
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: bold; color: #333; }
        .form-group input[type="file"] { padding: 10px; border: 2px dashed #ddd; border-radius: 5px; width: 100%; max-width: 500px; }
        .form-group textarea { width: 100%; min-height: 250px; padding: 15px; border: 1px solid #ddd; border-radius: 5px; font-family: 'Consolas', monospace; font-size: 14px; resize: vertical; }
        .form-group .help-text { font-size: 12px; color: #666; margin-top: 5px; }
        
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 14px; transition: all 0.3s; }
        .btn-primary { background: #667eea; color: white; }
        .btn-primary:hover { background: #5568d3; }
        .btn-success { background: #4caf50; color: white; }
        .btn-success:hover { background: #45a049; }
        .btn-download { background: #ff9800; color: white; text-decoration: none; padding: 10px 20px; border-radius: 5px; display: inline-block; }
        .btn-download:hover { background: #e68a00; }
        
        .message { padding: 15px 20px; border-radius: 5px; margin-bottom: 20px; }
        .message.success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .message.error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .message.warning { background: #fff3e0; color: #e65100; border: 1px solid #ffcc80; }
        
        .example-box { background: #f5f5f5; padding: 15px; border-radius: 5px; margin-top: 15px; font-size: 13px; }
        .example-box code { background: #e0e0e0; padding: 2px 5px; border-radius: 3px; font-family: monospace; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px; }
        .stat-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 10px; text-align: center; }
        .stat-card.green { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
        .stat-card.orange { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .stat-card h3 { margin: 0 0 10px 0; font-size: 14px; opacity: 0.9; }
        .stat-card .number { font-size: 28px; font-weight: bold; }
        
        @media screen and (max-width: 768px) {
            .container { padding: 10px; }
            .header { padding: 15px; }
            .header h1 { font-size: 18px; }
            .card { padding: 15px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-row">
                <h1>📊 数据管理</h1>
                <div class="header-nav">
                    <a href="index.php">📦 产品管理</a>
                    <a href="user_management.php">👥 用户管理</a>
                    <a href="database.php">📊 数据管理</a>
                    <a href="logout.php">🚪 退出</a>
                    <button class="pkg-toggle" onclick="togglePkgPanel()">📦 包装选项 ▾</button>
                </div>
            </div>
            <div id="pkgPanel" class="pkg-panel">
                <h3>📦 包装选项管理</h3>
                <!-- 新增表单 -->
                <form method="post" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:15px;padding:12px;background:#f9f9f9;border-radius:6px;">
                    <input type="hidden" name="pkg_action" value="add">
                    <div style="flex:1;min-width:120px;">
                        <label style="display:block;margin-bottom:3px;font-weight:bold;font-size:12px;">名称</label>
                        <input type="text" name="pkg_name" required placeholder="如: 纸箱" style="width:100%;padding:6px 10px;border:1px solid #ddd;border-radius:4px;font-size:13px;">
                    </div>
                    <div style="width:80px;">
                        <label style="display:block;margin-bottom:3px;font-weight:bold;font-size:12px;">排序</label>
                        <input type="number" name="pkg_sort" value="0" min="0" style="width:100%;padding:6px 10px;border:1px solid #ddd;border-radius:4px;font-size:13px;">
                    </div>
                    <div>
                        <button type="submit" class="btn-sm btn-sm-add" style="height:36px;padding:0 16px;">➕ 添加</button>
                    </div>
                </form>
                
                <!-- 现有选项列表 -->
                <table style="width:100%;border-collapse:collapse;font-size:12px;">
                    <thead>
                        <tr>
                            <th style="padding:8px;border:1px solid #ddd;text-align:left;width:50px;">ID</th>
                            <th style="padding:8px;border:1px solid #ddd;text-align:left;">名称</th>
                            <th style="padding:8px;border:1px solid #ddd;text-align:center;width:70px;">排序</th>
                            <th style="padding:8px;border:1px solid #ddd;text-align:center;width:140px;">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($all_pkg_options) > 0): ?>
                            <?php foreach ($all_pkg_options as $pkg): ?>
                            <tr>
                                <td style="padding:6px 8px;border:1px solid #ddd;"><?php echo $pkg['id']; ?></td>
                                <td style="padding:6px 8px;border:1px solid #ddd;">
                                    <span id="pkg_display_<?php echo $pkg['id']; ?>"><?php echo htmlspecialchars($pkg['name']); ?></span>
                                    <form method="post" id="pkg_edit_form_<?php echo $pkg['id']; ?>" style="display:none;margin:0;">
                                        <input type="hidden" name="pkg_action" value="edit">
                                        <input type="hidden" name="pkg_id" value="<?php echo $pkg['id']; ?>">
                                        <input type="text" name="pkg_name" value="<?php echo htmlspecialchars($pkg['name']); ?>" style="padding:4px 6px;border:1px solid #ddd;border-radius:4px;width:100px;font-size:12px;">
                                        <input type="number" name="pkg_sort" value="<?php echo $pkg['sort_order']; ?>" style="padding:4px 6px;border:1px solid #ddd;border-radius:4px;width:55px;font-size:12px;">
                                        <button type="submit" class="btn-sm btn-sm-add" style="padding:4px 8px;">保存</button>
                                        <button type="button" onclick="cancelEditPkg(<?php echo $pkg['id']; ?>)" class="btn-sm" style="padding:4px 8px;background:#999;color:white;">取消</button>
                                    </form>
                                </td>
                                <td style="padding:6px 8px;border:1px solid #ddd;text-align:center;"><?php echo $pkg['sort_order']; ?></td>
                                <td style="padding:6px 8px;border:1px solid #ddd;text-align:center;">
                                    <button type="button" onclick="editPkg(<?php echo $pkg['id']; ?>)" class="btn-sm btn-sm-edit">✏️ 编辑</button>
                                    <form method="post" style="display:inline;" onsubmit="return confirm('确定要删除包装选项「<?php echo htmlspecialchars($pkg['name']); ?>」吗？');">
                                        <input type="hidden" name="pkg_action" value="delete">
                                        <input type="hidden" name="pkg_id" value="<?php echo $pkg['id']; ?>">
                                        <button type="submit" class="btn-sm btn-sm-del">🗑️ 删除</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" style="padding:15px;text-align:center;color:#999;">暂无包装选项，请在上方添加</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <?php if ($message): ?>
        <div class="message <?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <?php echo $update_report; ?>
        
        <!-- 数据统计 -->
        <div class="stats-grid">
            <?php
            $total_result = $conn->query("SELECT COUNT(*) as cnt FROM product_dimensions");
            $total_count = $total_result->fetch_assoc()['cnt'];
            
            $with_dim = $conn->query("SELECT COUNT(*) as cnt FROM product_dimensions WHERE Length_cm > 0 OR Width_cm > 0 OR Height_cm > 0 OR Weight_kg > 0");
            $dim_count = $with_dim->fetch_assoc()['cnt'];
            
            $today = $conn->query("SELECT COUNT(*) as cnt FROM product_dimensions WHERE DATE(Update_Time) = CURDATE()");
            $today_count = $today->fetch_assoc()['cnt'];
            ?>
            <div class="stat-card">
                <h3>总产品数</h3>
                <div class="number"><?php echo $total_count; ?></div>
            </div>
            <div class="stat-card green">
                <h3>已设置件重尺</h3>
                <div class="number"><?php echo $dim_count; ?></div>
            </div>
            <div class="stat-card orange">
                <h3>今日更新</h3>
                <div class="number"><?php echo $today_count; ?></div>
            </div>
        </div>
        
        <!-- 批量导入 -->
        <div class="card">
            <h2>📥 批量导入数据</h2>
            <p style="color:#666;margin-bottom:20px;">支持导入新产品或更新已有产品数据（根据Product_ID匹配）</p>
            
            <a href="?download_template" class="btn-download">⬇️ 下载导入模板</a>
            
            <form method="post" enctype="multipart/form-data" style="margin-top:20px;">
                <div class="form-group">
                    <label>选择CSV文件:</label>
                    <input type="file" name="import_file" accept=".csv">
                    <div class="help-text">支持CSV格式，文件编码请使用UTF-8</div>
                </div>
                <button type="submit" name="import_submit" class="btn btn-primary">开始导入</button>
            </form>
            
            <div class="example-box">
                <strong>模板格式说明:</strong><br>
                <code>Product_ID,Product_Title,SKU_No,Product_No,Product_barcode,Weight_kg,Length_cm,Width_cm,Height_cm,Packaging,Shelf_Location</code><br><br>
                <strong>示例数据:</strong><br>
                <code>P0012345678901,示例产品标题,SKU-001,PN-001,6901234567890,0.500,25.50,15.00,8.00,纸箱,A-01-03</code><br><br>
                <strong>说明:</strong>
                <ul style="margin:5px 0 0 0;padding-left:20px;">
                    <li>Weight_kg: 重量，单位kg（如0.500表示500g）</li>
                    <li>Length_cm/Width_cm/Height_cm: 长/宽/高，单位cm</li>
                    <li>如果Product_ID已存在，将更新该产品信息</li>
                </ul>
            </div>
        </div>
        

        <!-- 批量更新件重尺 -->
        <div class="card">
            <h2>🔄 批量更新件重尺</h2>
            <p style="color:#666;margin-bottom:20px;">提取货品ID，在数据库的<strong style="color:#e91e63;">Product_barcode（条码）</strong>字段中匹配查找，然后更新该产品的件重尺</p>
            
            <form method="post">
                <div class="form-group">
                    <label>粘贴要更新的数据:</label>
                    <textarea name="update_text" placeholder="<?php echo htmlspecialchars('示例格式:

货品ID: [1050741100012]，最新件重尺变更时间：5月17日 18:50:23
尺寸: 长[293]mm × 宽[169]mm × 高[88]mm 重量: [297]g

货品ID: [1048041847865]，最新件重尺变更时间：5月17日 21:40:39
尺寸: 长[303]mm × 宽[235]mm × 高[75]mm 重量: [290]g

每条记录之间用空行分隔即可'); ?>"></textarea>
                </div>
                <button type="submit" name="batch_update_submit" class="btn btn-success">🔍 解析并更新</button>
            </form>
            
            <div class="example-box">
                <strong>匹配逻辑说明：</strong>
                <ol style="margin:5px 0 0 0;padding-left:20px;font-size:13px;">
                    <li><strong>提取</strong>：从输入文本中提取"货品ID/产品ID"后的数字（如 <code>1050741100012</code>）</li>
                    <li><strong>匹配</strong>：用该数字在数据库 <code>Product_barcode</code> 字段中查找记录</li>
                    <li><strong>更新</strong>：找到后更新该产品的长、宽、高、重量</li>
                    <li><strong>单位转换</strong>：mm→cm, g→kg（自动转换）</li>
                </ol>
            </div>
        </div>
    </div>
    <script>
    // 包装选项面板展开/折叠
    function togglePkgPanel() {
        document.getElementById('pkgPanel').classList.toggle('show');
    }
    // 包装选项内联编辑
    function editPkg(id) {
        document.getElementById('pkg_display_' + id).style.display = 'none';
        document.getElementById('pkg_edit_form_' + id).style.display = 'block';
    }
    function cancelEditPkg(id) {
        document.getElementById('pkg_display_' + id).style.display = 'inline';
        document.getElementById('pkg_edit_form_' + id).style.display = 'none';
    }
    </script>
</body>
</html>
<?php $conn->close(); ?>
