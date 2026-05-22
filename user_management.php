<?php
// =====================================================
// 用户管理页面
// =====================================================
session_start();

// 检查登录状态
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// 检查是否是管理员
if ($_SESSION['admin_role'] !== 'admin') {
    die("权限不足，只有管理员可以访问此页面");
}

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

$message = '';
$message_type = 'success';

// 处理操作
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action === 'add') {
        $new_username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $new_password = isset($_POST['password']) ? $_POST['password'] : '';
        $display_name = isset($_POST['display_name']) ? trim($_POST['display_name']) : '';
        $role = isset($_POST['role']) ? $_POST['role'] : 'operator';
        
        if (empty($new_username) || empty($new_password)) {
            $message = "用户名和密码不能为空";
            $message_type = 'error';
        } else {
            // 检查用户名是否存在
            $check_sql = "SELECT ID FROM `admin_users` WHERE `username` = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("s", $new_username);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $message = "用户名已存在";
                $message_type = 'error';
            } else {
                $insert_sql = "INSERT INTO `admin_users` (`username`, `password`, `display_name`, `role`) VALUES (?, ?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_sql);
                $insert_stmt->bind_param("ssss", $new_username, $new_password, $display_name, $role);
                
                if ($insert_stmt->execute()) {
                    $message = "用户添加成功";
                    $message_type = 'success';
                } else {
                    $message = "添加失败";
                    $message_type = 'error';
                }
            }
        }
    } elseif ($action === 'delete') {
        $delete_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        
        if ($delete_id == $_SESSION['admin_id']) {
            $message = "不能删除当前登录的用户";
            $message_type = 'error';
        } else {
            $delete_sql = "DELETE FROM `admin_users` WHERE `ID` = ?";
            $delete_stmt = $conn->prepare($delete_sql);
            $delete_stmt->bind_param("i", $delete_id);
            
            if ($delete_stmt->execute()) {
                $message = "用户删除成功";
                $message_type = 'success';
            } else {
                $message = "删除失败";
                $message_type = 'error';
            }
        }
    } elseif ($action === 'update') {
        $update_id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $new_password = isset($_POST['password']) ? $_POST['password'] : '';
        $display_name = isset($_POST['display_name']) ? trim($_POST['display_name']) : '';
        $role = isset($_POST['role']) ? $_POST['role'] : 'operator';
        $status = isset($_POST['status']) ? 1 : 0;
        
        if (!empty($new_password)) {
            $update_sql = "UPDATE `admin_users` SET `password` = ?, `display_name` = ?, `role` = ?, `status` = ? WHERE `ID` = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("sssii", $new_password, $display_name, $role, $status, $update_id);
        } else {
            $update_sql = "UPDATE `admin_users` SET `display_name` = ?, `role` = ?, `status` = ? WHERE `ID` = ?";
            $update_stmt = $conn->prepare($update_sql);
            $update_stmt->bind_param("ssii", $display_name, $role, $status, $update_id);
        }
        
        if ($update_stmt->execute()) {
            $message = "用户更新成功";
            $message_type = 'success';
        } else {
            $message = "更新失败";
            $message_type = 'error';
        }
    } elseif ($action === 'save_settings') {
        // 保存系统设置
        $require_login = isset($_POST['require_login']) ? 'true' : 'false';
        $operator_can_export = isset($_POST['operator_can_export']) ? 'true' : 'false';
        $operator_can_edit_shelf = isset($_POST['operator_can_edit_shelf']) ? 'true' : 'false';
        
        // 读取现有配置
        $config_path = 'config.ini';
        $config_content = file_get_contents($config_path);
        
        // 更新 require_login 设置
        if (preg_match('/require_login\s*=\s*.*/i', $config_content)) {
            $config_content = preg_replace('/require_login\s*=\s*.*/i', "require_login = $require_login", $config_content);
        } else {
            $config_content .= "\nrequire_login = $require_login";
        }
        
        // 更新 operator_can_export 设置
        if (preg_match('/operator_can_export\s*=\s*.*/i', $config_content)) {
            $config_content = preg_replace('/operator_can_export\s*=\s*.*/i', "operator_can_export = $operator_can_export", $config_content);
        } else {
            $config_content .= "\noperator_can_export = $operator_can_export";
        }
        
        // 更新 operator_can_edit_shelf 设置
        if (preg_match('/operator_can_edit_shelf\s*=\s*.*/i', $config_content)) {
            $config_content = preg_replace('/operator_can_edit_shelf\s*=\s*.*/i', "operator_can_edit_shelf = $operator_can_edit_shelf", $config_content);
        } else {
            $config_content .= "\noperator_can_edit_shelf = $operator_can_edit_shelf";
        }
        
        if (file_put_contents($config_path, $config_content)) {
            $config = parse_ini_file('config.ini', true);
            $message = "系统设置已保存";
            $message_type = 'success';
        } else {
            $message = "设置保存失败";
            $message_type = 'error';
        }
    }
}

// 重新加载配置
$config = parse_ini_file('config.ini', true);
$require_login = isset($config['system']['require_login']) ? ($config['system']['require_login'] === true || $config['system']['require_login'] === 'true' || $config['system']['require_login'] === '1') : true;
$operator_can_export = isset($config['system']['operator_can_export']) ? ($config['system']['operator_can_export'] === true || $config['system']['operator_can_export'] === 'true' || $config['system']['operator_can_export'] === '1') : false;
$operator_can_edit_shelf = isset($config['system']['operator_can_edit_shelf']) ? ($config['system']['operator_can_edit_shelf'] === true || $config['system']['operator_can_edit_shelf'] === 'true' || $config['system']['operator_can_edit_shelf'] === '1') : true;

// 分页设置
$per_page = 50;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $per_page;

// 获取用户总数
$count_sql = "SELECT COUNT(*) as total FROM `admin_users`";
$count_result = $conn->query($count_sql);
$total_users = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_users / $per_page);

// 获取当前页用户
$sql = "SELECT * FROM `admin_users` ORDER BY `ID` ASC LIMIT $offset, $per_page";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户管理 - 件重尺管理系统</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f4f4f4;
        }
        .container {
            max-width: 1200px;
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
            margin-bottom: 20px;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
        }
        .btn-primary { background-color: #4CAF50; color: white; }
        .btn-primary:hover { background-color: #45a049; }
        .btn-secondary { background-color: #2196F3; color: white; }
        .btn-secondary:hover { background-color: #1976D2; }
        .btn-danger { background-color: #f44336; color: white; }
        .btn-danger:hover { background-color: #d32f2f; }
        .message {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .message.success { background-color: #e8f5e9; color: #2e7d32; border: 1px solid #4CAF50; }
        .message.error { background-color: #ffebee; color: #c62828; border: 1px solid #f44336; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px 10px;
            border: 1px solid #ddd;
            text-align: left;
        }
        th { background-color: #4CAF50; color: white; font-weight: bold; }
        tr:nth-child(even) { background-color: #f9f9f9; }
        .status-enable { color: #4CAF50; font-weight: bold; }
        .status-disable { color: #f44336; font-weight: bold; }
        .role-admin { color: #9c27b0; font-weight: bold; }
        .role-operator { color: #2196F3; font-weight: bold; }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
        }
        .modal.show { display: flex; }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 8px;
            width: 400px;
            max-width: 90%;
        }
        .modal h3 {
            margin-top: 0;
            color: #333;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #555;
            font-weight: bold;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .modal-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }
        .current-user {
            color: #666;
            font-size: 14px;
        }
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 5px;
            margin-top: 20px;
            flex-wrap: wrap;
        }
        .pagination a, .pagination span {
            padding: 8px 14px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-decoration: none;
            color: #333;
            background: #fff;
        }
        .pagination a:hover {
            background-color: #4CAF50;
            color: white;
            border-color: #4CAF50;
        }
        .pagination .current {
            background-color: #4CAF50;
            color: white;
            border-color: #4CAF50;
        }
        .pagination .disabled {
            color: #ccc;
            cursor: not-allowed;
        }
        .pagination-info {
            text-align: center;
            color: #666;
            margin-top: 10px;
            font-size: 14px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>用户管理</h2>
    
    <div class="header-bar">
        <div class="current-user">
            当前用户: <strong><?php echo htmlspecialchars($_SESSION['admin_display_name']); ?></strong> 
            (<?php echo htmlspecialchars($_SESSION['admin_username']); ?>)
            | <a href="index.php">返回主页</a>
        </div>
        <div>
            <button class="btn btn-primary" onclick="openAddModal()">添加用户</button>
        </div>
    </div>
    
    <?php if ($message): ?>
    <div class="message <?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <!-- 系统设置区域 -->
    <div style="background:#f5f5f5;padding:15px;border-radius:5px;margin-bottom:20px;">
        <h4 style="margin:0 0 10px 0;color:#333;">系统设置</h4>
        <form method="post" style="display:flex;flex-wrap:wrap;align-items:center;gap:20px;">
            <input type="hidden" name="action" value="save_settings">
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                <input type="checkbox" name="require_login" id="require_login" <?php echo $require_login ? 'checked' : ''; ?>>
                <span>访问首页需要登录</span>
            </label>
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                <input type="checkbox" name="operator_can_export" id="operator_can_export" <?php echo $operator_can_export ? 'checked' : ''; ?>>
                <span>允许操作员导出Excel</span>
            </label>
            <label style="display:flex;align-items:center;gap:8px;cursor:pointer;">
                <input type="checkbox" name="operator_can_edit_shelf" id="operator_can_edit_shelf" <?php echo $operator_can_edit_shelf ? 'checked' : ''; ?>>
                <span>允许操作员修改货架位置</span>
            </label>
            <button type="submit" class="btn btn-secondary">保存设置</button>
        </form>
    </div>
    
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>用户名</th>
                <th>显示名称</th>
                <th>角色</th>
                <th>状态</th>
                <th>最后登录</th>
                <th>创建时间</th>
                <th>操作</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
                <td><?php echo $row['ID']; ?></td>
                <td><?php echo htmlspecialchars($row['username']); ?></td>
                <td><?php echo htmlspecialchars($row['display_name']); ?></td>
                <td><span class="role-<?php echo $row['role']; ?>"><?php echo $row['role'] === 'admin' ? '管理员' : '操作员'; ?></span></td>
                <td><span class="status-<?php echo $row['status'] ? 'enable' : 'disable'; ?>"><?php echo $row['status'] ? '启用' : '禁用'; ?></span></td>
                <td><?php echo isset($row['last_login']) && $row['last_login'] ? $row['last_login'] : '从未登录'; ?></td>
                <td><?php echo $row['create_time']; ?></td>
                <td>
                    <button class="btn btn-secondary" onclick="openEditModal(<?php echo $row['ID']; ?>, '<?php echo addslashes($row['username']); ?>', '<?php echo addslashes($row['display_name']); ?>', '<?php echo $row['role']; ?>', <?php echo $row['status']; ?>)">编辑</button>
                    <?php if ($row['ID'] != $_SESSION['admin_id']): ?>
                    <button class="btn btn-danger" onclick="confirmDelete(<?php echo $row['ID']; ?>, '<?php echo addslashes($row['username']); ?>')">删除</button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page-1; ?>">上一页</a>
        <?php else: ?>
            <span class="disabled">上一页</span>
        <?php endif; ?>

        <?php
        // 显示页码
        $start = max(1, $page - 2);
        $end = min($total_pages, $page + 2);
        if ($start > 1) {
            echo '<a href="?page=1">1</a>';
            if ($start > 2) echo '<span>...</span>';
        }
        for ($i = $start; $i <= $end; $i++) {
            if ($i == $page) {
                echo '<span class="current">' . $i . '</span>';
            } else {
                echo '<a href="?page=' . $i . '">' . $i . '</a>';
            }
        }
        if ($end < $total_pages) {
            if ($end < $total_pages - 1) echo '<span>...</span>';
            echo '<a href="?page=' . $total_pages . '">' . $total_pages . '</a>';
        }
        ?>

        <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page+1; ?>">下一页</a>
        <?php else: ?>
            <span class="disabled">下一页</span>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="pagination-info">
        共 <?php echo $total_users; ?> 个用户，第 <?php echo $page; ?> / <?php echo $total_pages; ?> 页
    </div>
</div>

<!-- 添加用户模态框 -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <h3>添加用户</h3>
        <form method="post">
            <input type="hidden" name="action" value="add">
            <div class="form-group">
                <label>用户名</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>密码</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>显示名称</label>
                <input type="text" name="display_name">
            </div>
            <div class="form-group">
                <label>角色</label>
                <select name="role">
                    <option value="operator">操作员</option>
                    <option value="admin">管理员</option>
                </select>
            </div>
            <div class="modal-buttons">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">取消</button>
                <button type="submit" class="btn btn-primary">添加</button>
            </div>
        </form>
    </div>
</div>

<!-- 编辑用户模态框 -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <h3>编辑用户</h3>
        <form method="post">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" id="edit_id">
            <div class="form-group">
                <label>用户名</label>
                <input type="text" id="edit_username" disabled>
            </div>
            <div class="form-group">
                <label>新密码（留空则不修改）</label>
                <input type="password" name="password">
            </div>
            <div class="form-group">
                <label>显示名称</label>
                <input type="text" name="display_name" id="edit_display_name">
            </div>
            <div class="form-group">
                <label>角色</label>
                <select name="role" id="edit_role">
                    <option value="operator">操作员</option>
                    <option value="admin">管理员</option>
                </select>
            </div>
            <div class="form-group">
                <label><input type="checkbox" name="status" value="1" id="edit_status"> 启用</label>
            </div>
            <div class="modal-buttons">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">取消</button>
                <button type="submit" class="btn btn-primary">保存</button>
            </div>
        </form>
    </div>
</div>

<!-- 删除确认模态框 -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <h3>确认删除</h3>
        <p id="deleteMessage"></p>
        <form method="post">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" id="delete_id">
            <div class="modal-buttons">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">取消</button>
                <button type="submit" class="btn btn-danger">删除</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('addModal').classList.add('show');
}
function openEditModal(id, username, displayName, role, status) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_username').value = username;
    document.getElementById('edit_display_name').value = displayName;
    document.getElementById('edit_role').value = role;
    document.getElementById('edit_status').checked = status == 1;
    document.getElementById('editModal').classList.add('show');
}
function confirmDelete(id, username) {
    document.getElementById('delete_id').value = id;
    document.getElementById('deleteMessage').textContent = '确定要删除用户 "' + username + '" 吗？此操作不可撤销。';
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
</script>

<?php $conn->close(); ?>
</body>
</html>
