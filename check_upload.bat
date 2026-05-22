@echo off
chcp 65001 >nul
echo ========================================
echo   图片上传环境检查
echo ========================================
echo.

set SCRIPT_DIR=%~dp0
set PIC_DIR=%SCRIPT_DIR%pic

echo [1] 检查 pic 目录是否存在...
if not exist "%PIC_DIR%" (
    echo     目录不存在，正在创建...
    mkdir "%PIC_DIR%"
    if exist "%PIC_DIR%" (
        echo     [OK] 目录创建成功
    ) else (
        echo     [ERROR] 无法创建目录！
    )
) else (
    echo     [OK] 目录已存在
)

echo.
echo [2] 检查目录权限...
icacls "%PIC_DIR%" 2>nul
if %errorlevel% neq 0 (
    echo     [WARNING] 无法读取权限信息（可能需要管理员权限）
)

echo.
echo [3] 测试写入权限...
echo test > "%PIC_DIR%\test_write.txt"
if exist "%PIC_DIR%\test_write.txt" (
    echo     [OK] 可以写入文件
    del "%PIC_DIR%\test_write.txt" /q
) else (
    echo     [ERROR] 无法写入文件！权限不足
)

echo.
echo [4] 检查目录详细信息...
dir "%PIC_DIR%" /a 2>nul | findstr /i "<DIR>"
echo.
echo [5] 当前目录路径: %SCRIPT_DIR%
echo [6] 图片目录路径: %PIC_DIR%

echo.
echo ========================================
echo   PHP 配置检查
echo ========================================
echo.
echo 请检查 php.ini 中的以下配置:
echo   upload_max_filesize = 50M
echo   post_max_size = 50M
echo   max_execution_time = 300
echo.
echo 请检查 Nginx 配置中的以下设置:
echo   client_max_body_size 50M;
echo.
echo ========================================
echo   手动检查方法
echo ========================================
echo.
echo 在浏览器中访问:
echo   http://localhost/warehouse/get_images.php?id=1
echo.
echo 如果返回 [] 表示正常（无图片）
echo 如果报错请检查 PHP 和数据库配置
echo.
pause
