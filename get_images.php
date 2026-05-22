<?php
// 获取产品的图片列表（JSON API）
header('Content-Type: application/json; charset=utf-8');

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$upload_dir = 'pic/';
$extensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'];
$images = [];

for ($i = 1; $i <= 10; $i++) {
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

echo json_encode($images);
