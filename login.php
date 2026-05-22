<?php
// =====================================================
// 管理员登录页面
// =====================================================
session_start();

// 如果已登录，跳转到主页
if (isset($_SESSION['admin_id']) && isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header("Location: index.php");
    exit;
}

// 处理登录请求
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $config = parse_ini_file('config.ini', true);
    
    $servername = $config['database']['servername'];
    $username = $config['database']['username'];
    $password = $config['database']['password'];
    $dbname = $config['database']['dbname'];
    
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    if ($conn->connect_error) {
        $error = "数据库连接失败";
    } else {
        $conn->set_charset("utf8mb4");
        
        $input_username = isset($_POST['username']) ? trim($_POST['username']) : '';
        $input_password = isset($_POST['password']) ? $_POST['password'] : '';
        
        if (empty($input_username) || empty($input_password)) {
            $error = "用户名和密码不能为空";
        } else {
            $sql = "SELECT * FROM `admin_users` WHERE `username` = ? AND `status` = 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $input_username);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                // 验证密码（明文比对）
                if ($input_password === $user['password']) {
                    // 更新最后登录时间
                    $update_sql = "UPDATE `admin_users` SET `last_login` = NOW() WHERE `ID` = ?";
                    $update_stmt = $conn->prepare($update_sql);
                    $update_stmt->bind_param("i", $user['ID']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    // 登录成功
                    $_SESSION['admin_id'] = $user['ID'];
                    $_SESSION['admin_username'] = $user['username'];
                    $_SESSION['admin_display_name'] = $user['display_name'];
                    $_SESSION['admin_role'] = $user['role'];
                    $_SESSION['admin_logged_in'] = true;
                    
                    header("Location: index.php");
                    exit;
                } else {
                    $error = "用户名或密码错误";
                }
            } else {
                $error = "用户名或密码错误";
            }
            
            $stmt->close();
        }
        
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理员登录 - 件重尺管理系统</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .login-container {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 400px;
        }
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 24px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: bold;
        }
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        input[type="text"]:focus,
        input[type="password"]:focus {
            outline: none;
            border-color: #4CAF50;
            box-shadow: 0 0 3px rgba(76, 175, 80, 0.3);
        }
        .btn-login {
            width: 100%;
            padding: 12px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background-color 0.3s;
        }
        .btn-login:hover {
            background-color: #45a049;
        }
        .error {
            background-color: #ffebee;
            color: #c62828;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
            text-align: center;
        }
        .info {
            margin-top: 20px;
            padding: 15px;
            background-color: #e3f2fd;
            border-radius: 5px;
            font-size: 12px;
            color: #1565c0;
        }
        .info strong {
            display: block;
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <h1>件重尺管理系统</h1>
        <h2 style="text-align:center;color:#666;font-size:16px;margin-top:-20px;margin-bottom:30px;">管理员登录</h2>
        
        <?php if ($error): ?>
        <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="post">
            <div class="form-group">
                <label for="username">用户名</label>
                <input type="text" id="username" name="username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" placeholder="请输入用户名" required>
            </div>
            
            <div class="form-group">
                <label for="password">密码</label>
                <input type="password" id="password" name="password" placeholder="请输入密码" required>
            </div>
            
            <button type="submit" class="btn-login">登 录</button>
        </form>
        
        <div class="info">
            <strong>提示：</strong>
            <p>如果您是管理员，请联系管理员获取用户名和密码。</p>
        </div>
        
        <div style="margin-top:20px;text-align:center;">
            <a href="index.php" style="color:#2196F3;text-decoration:none;font-size:14px;">← 返回主页</a>
        </div>
        
    </div>
</body>
</html>
