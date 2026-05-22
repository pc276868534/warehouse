<?php
/**
 * CSS 样式模块
 */
?>
<style>
* { box-sizing: border-box; }
body { font-family: Arial, "Microsoft YaHei", sans-serif; margin: 20px; background-color: #f4f4f4; }
.container { max-width: 98%; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
h2 { color: #333; margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #4CAF50; }
.header-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
.stats, .user-info { color: #666; font-size: 13px; }
.user-info a { color: #2196F3; text-decoration: none; margin-left: 10px; }
/* 基础按钮 */
.btn { padding: 8px 16px; border: none; border-radius: 5px; cursor: pointer; font-size: 13px; text-decoration: none; color: white; display: inline-block; }
.btn-reset { background-color: #666; }
.btn-reset:hover { background-color: #555; }
.btn-add { background-color: #2196F3; }
.btn-add:hover { background-color: #1976D2; }
.btn-export { background-color: #FF9800; }
.btn-export:hover { background-color: #F57C00; }
.btn-edit { background-color: #2196F3; padding: 3px 6px; font-size: 10px; height: auto; }
.btn-delete { background-color: #f44336; padding: 3px 6px; font-size: 10px; height: auto; }
.btn-upload { background-color: #9C27B0; padding: 3px 6px; font-size: 10px; height: auto; }

/* 统一工具栏：所有元素同高同行（兼容火狐/Edge/手机） */
.toolbar { display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; gap: 8px; flex-wrap: wrap; }
.toolbar .btn { display: -webkit-inline-flex; display: inline-flex; -webkit-align-items: center; align-items: center; -webkit-justify-content: center; justify-content: center; height: 38px; line-height: 38px; padding: 0 16px; font-size: 13px; white-space: nowrap; -webkit-flex-shrink: 0; flex-shrink: 0; box-sizing: border-box; vertical-align: middle; }
.toolbar input[type="submit"] { height: 38px; line-height: 38px; padding: 0 16px; font-size: 13px; white-space: nowrap; -webkit-flex-shrink: 0; flex-shrink: 0; box-sizing: border-box; vertical-align: middle; }
.toolbar input[type="text"] { height: 38px; padding: 0 12px; border: 1px solid #ddd; border-radius: 5px; font-size: 13px; box-sizing: border-box; min-width: 160px; vertical-align: middle; }
input[type="submit"] { background-color: #4CAF50; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; }
input[type="submit"]:hover { background-color: #45a049; }

/* 搜索表单在工具栏内 */
.search-form { display: -webkit-flex; display: flex; -webkit-align-items: center; align-items: center; gap: 8px; margin: 0; }
.btn-upload:hover { background-color: #7B1FA2; }
.btn-confirm-upload { background-color: #4CAF50 !important; color: white !important; }
.btn-confirm-upload:hover { background-color: #45a049 !important; }
.btn-confirm-delete { background-color: #f44336 !important; color: white !important; }
.btn-confirm-delete:hover { background-color: #d32f2f !important; }
.message { padding: 12px; border-radius: 5px; margin-bottom: 20px; }
.message.success { background-color: #e8f5e9; color: #2e7d32; border: 1px solid #4CAF50; }
.message.error { background-color: #ffebee; color: #c62828; border: 1px solid #f44336; }

/* 表格 */
.table-wrapper { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; margin-top: 20px; }
table { width: 100%; border-collapse: collapse; font-size: 13px; table-layout: fixed; }
th, td { padding: 4px 8px; border: 1px solid #ddd; text-align: left; line-height: 1.4; font-size: 12px; }
th { white-space: nowrap; background-color: #4CAF50; color: white; font-weight: bold; font-size: 12px; padding: 5px 8px; }
/* 默认所有单元格单行显示，超出隐藏 */
td { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
td.action-cell, td.preview-cell { white-space: nowrap; overflow: visible; text-overflow: clip; }
td.title-cell { max-width: 180px; }
tr:nth-child(even) { background-color: #f9f9f9; }
tr:hover { background-color: #f1f1f1; }
/* 鼠标悬停整行：该行所有单元格完整显示 */
tr:hover td:not(.action-cell):not(.preview-cell) { background-color: #e3f2fd !important; white-space: normal !important; word-break: break-all; overflow: visible !important; text-overflow: unset !important; }
td.action-cell, td.preview-cell { background: inherit !important; }
tr:hover td.action-cell, tr:hover td.preview-cell { background: inherit !important; }
/* 移动端点击展开整行 */
tr.row-expanded td:not(.action-cell):not(.preview-cell) { white-space: normal !important; word-break: break-all; overflow: visible !important; text-overflow: unset !important; background-color: #e3f2fd !important; }
.highlight { background-color: yellow; font-weight: bold; }
.dimensions { text-align: center; font-size: 12px; }
.action-cell { text-align: center; white-space: nowrap; width: 1%; overflow: visible; }
.action-cell:hover { overflow: visible; white-space: nowrap; }
.preview-cell { text-align: center; }
.dimension-value { font-weight: bold; color: #333; }
.shelf-location { color: #E91E63; font-weight: bold; }
.empty-result { text-align: center; padding: 40px; color: #999; }
.pagination { display: flex; justify-content: center; align-items: center; gap: 5px; margin-top: 20px; flex-wrap: wrap; }
.pagination a, .pagination span { padding: 6px 12px; border: 1px solid #ddd; border-radius: 4px; text-decoration: none; color: #333; background: #fff; font-size: 13px; }
.pagination a:hover { background-color: #4CAF50; color: white; border-color: #4CAF50; }
.pagination .current { background-color: #4CAF50; color: white; border-color: #4CAF50; }
.pagination .disabled { color: #ccc; cursor: not-allowed; }
.footer { margin-top: 20px; text-align: center; color: #999; font-size: 12px; }

/* 预览按钮 */
.btn-preview { background-color: #FF9800; color: white; border: none; padding: 4px 10px; border-radius: 4px; cursor: pointer; font-size: 11px; white-space: nowrap; display: inline-block; line-height: normal; height: auto; min-width: unset; max-width: none; box-sizing: border-box; }
.btn-preview:hover, .btn-preview:active, .btn-preview:focus { background-color: #FF9800 !important; color: white !important; transform: none !important; box-shadow: none !important; padding: 4px 10px !important; font-size: 11px !important; border: none !important; outline: none !important; width: auto !important; height: auto !important; }

/* Firefox 特定修复 */
@-moz-document url-prefix() {
    table { table-layout: fixed; }
    th, td { overflow: hidden; }
    td { text-overflow: ellipsis; }
    td.action-cell, td.preview-cell { overflow: visible; text-overflow: clip; }
    select.form-select { padding: 6px 4px; }
}

/* 模态窗口 */
.modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.85); justify-content: center; align-items: center; }
.modal.show { display: flex; }
.modal-content { background: white; padding: 30px; border-radius: 8px; width: 550px; max-width: 90%; max-height: 90vh; overflow-y: auto; }
.modal h3 { margin-top: 0; color: #333; border-bottom: 2px solid #4CAF50; padding-bottom: 10px; }
.form-group { margin-bottom: 15px; }
.form-group label { display: block; margin-bottom: 5px; color: #555; font-weight: bold; }
.form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-family: inherit; }
.form-group select { background: white; cursor: pointer; appearance: auto; -moz-appearance: auto; -webkit-appearance: auto; }
.form-group input.readonly { background-color: #f0f0f0; color: #888; cursor: not-allowed; }
.form-row { display: flex; gap: 15px; }
.form-row .form-group { flex: 1; }
.modal-buttons { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }

/* 图片预览模态 */
.image-modal .modal-content { background: transparent; width: 95vw; max-width: 1400px; height: 95vh; max-height: 900px; padding: 50px 20px 20px; display: flex; flex-direction: column; }
.preview-wrapper { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
.preview-container { flex: 1; position: relative; display: flex; justify-content: center; align-items: center; overflow: auto; background: rgba(0,0,0,0.3); border-radius: 8px; }
.preview-container img { max-width: 100%; max-height: 100%; width: auto; height: auto; }
.modal-img { border: 3px solid #fff; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.5); cursor: move; transform-origin: center center; transition: transform 0.1s ease; }
.modal-info { color: white; margin: 15px 0 10px; font-size: 16px; text-align: center; }
.modal-close { position: fixed; top: env(safe-area-inset-top, 15px); right: env(safe-area-inset-right, 15px); color: white; font-size: 28px; font-weight: bold; cursor: pointer; width: 50px; height: 50px; line-height: 50px; text-align: center; background: rgba(0,0,0,0.6); border-radius: 50%; z-index: 1001; touch-action: manipulation; -webkit-tap-highlight-color: rgba(255,255,255,0.3); }
.modal-close:hover { background: rgba(0,0,0,0.8); }
.modal-error { color: #ff6b6b; padding: 40px; font-size: 18px; }
.zoom-hint { color: rgba(255,255,255,0.6); font-size: 12px; text-align: center; }

/* 图片导航 */
.image-nav { display: flex; justify-content: center; align-items: center; gap: 10px; margin-top: 15px; flex-wrap: wrap; }
.image-nav .nav-btn { background: rgba(255,255,255,0.2); color: white; border: none; padding: 8px 15px; border-radius: 5px; cursor: pointer; font-size: 14px; }
.image-nav .nav-btn:hover { background: rgba(255,255,255,0.4); }
.image-nav .nav-btn:disabled { background: rgba(255,255,255,0.1); color: rgba(255,255,255,0.3); cursor: not-allowed; }
.image-nav .page-indicator { color: white; font-size: 14px; padding: 8px 15px; background: rgba(255,255,255,0.1); border-radius: 4px; }
.image-nav .thumbs-list { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; margin-top: 10px; max-height: 80px; overflow-y: auto; }
.image-nav .thumb { width: 50px; height: 50px; object-fit: cover; border: 2px solid transparent; border-radius: 4px; cursor: pointer; opacity: 0.6; transition: all 0.2s; }
.image-nav .thumb:hover { opacity: 1; }
.image-nav .thumb.active { border-color: #FF9800; opacity: 1; }

/* 图片上传 */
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
.image-thumb .delete-btn { position: absolute; top: -8px; right: -8px; width: 20px; height: 20px; background: #f44336; color: white; border: none; border-radius: 50%; font-size: 12px; cursor: pointer; line-height: 20px; }

/* ===== 响应式设计 ===== */
@media screen and (max-width: 768px) {
    body { margin: 10px; }
    .container { padding: 10px; }
    h2 { font-size: 16px; margin-bottom: 12px; }
    .header-bar { flex-direction: column; align-items: stretch; gap: 10px; }
    .toolbar { display: -webkit-flex !important; display: flex !important; -webkit-flex-direction: row !important; flex-direction: row !important; -webkit-align-items: center !important; align-items: center !important; flex-wrap: nowrap !important; gap: 5px !important; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .toolbar .btn { height: 38px !important; line-height: 38px !important; padding: 0 14px !important; font-size: 14px !important; white-space: nowrap !important; }
    .toolbar input[type="submit"] { height: 38px !important; padding: 0 14px !important; font-size: 14px !important; }
    .toolbar input[type="text"] { height: 38px !important; padding: 6px 10px !important; font-size: 14px !important; min-width: 120px !important; max-width: none !important; flex: 1 1 auto !important; }
    .search-form { display: -webkit-flex !important; display: flex !important; -webkit-flex-direction: row !important; flex-direction: row !important; -webkit-align-items: center !important; align-items: center !important; gap: 5px !important; -webkit-flex: 1 1 auto; flex: 1 1 auto; min-width: 0; margin: 0 !important; }
    .stats, .user-info { text-align: center; font-size: 12px; }
    .stats { margin-bottom: 10px; }
    
    /* 移动端表格 */
    .table-wrapper { overflow-x: auto !important; -webkit-overflow-scrolling: touch; margin: 10px -10px; padding: 0 10px; width: calc(100% + 20px); }
    table { width: 1100px !important; min-width: 1100px !important; table-layout: fixed !important; font-size: 10px !important; }
    thead th, tbody td { padding: 3px 2px !important; line-height: 1.2 !important; font-size: 10px !important; overflow: hidden !important; text-overflow: ellipsis !important; white-space: nowrap !important; }
    thead th { padding: 5px 3px !important; background-color: #4CAF50 !important; color: white !important; font-size: 10px !important; }
    thead th:nth-child(1), tbody td:nth-child(1) { width: 30px !important; min-width: 30px !important; }
    thead th:nth-child(2), tbody td:nth-child(2) { width: 65px !important; min-width: 65px !important; }
    thead th:nth-child(3), tbody td:nth-child(3) { width: 160px !important; min-width: 160px !important; }
    thead th:nth-child(4), tbody td:nth-child(4) { width: 90px !important; min-width: 90px !important; }
    thead th:nth-child(5), tbody td:nth-child(5) { width: 75px !important; min-width: 75px !important; }
    thead th:nth-child(6), tbody td:nth-child(6) { width: 100px !important; min-width: 100px !important; }
    thead th:nth-child(7), tbody td:nth-child(7) { width: 55px !important; min-width: 55px !important; }
    thead th:nth-child(8), tbody td:nth-child(8), thead th:nth-child(9), tbody td:nth-child(9), thead th:nth-child(10), tbody td:nth-child(10) { width: 45px !important; min-width: 45px !important; }
    thead th:nth-child(11), tbody td:nth-child(11) { width: 55px !important; min-width: 55px !important; }
    thead th:nth-child(12), tbody td:nth-child(12) { width: 70px !important; min-width: 70px !important; }
    thead th:nth-child(13), tbody td:nth-child(13) { width: 55px !important; min-width: 55px !important; }
    thead th:nth-child(14), tbody td:nth-child(14) { width: 130px !important; min-width: 130px !important; }
    
    .btn-group { display: flex; gap: 4px; flex-wrap: wrap; justify-content: center; }
    .btn { padding: 6px 12px; font-size: 11px; }
    .pagination { gap: 2px; }
    .pagination a, .pagination span { padding: 5px 8px; font-size: 11px; }
    .modal-content { width: 95%; padding: 15px; }
    .form-row { flex-direction: column; gap: 0; }
    .modal-buttons { flex-direction: column; }
    .modal-buttons .btn { width: 100%; }
    .image-modal .modal-close { top: auto; bottom: auto; right: auto; left: 50%; transform: translateX(-50%); top: env(safe-area-inset-top, 10px); width: 60px; height: 60px; line-height: 60px; font-size: 32px; background: rgba(0,0,0,0.7); }
    .image-modal .modal-content { padding-top: 80px; }
}

@media screen and (max-width: 480px) {
    body { margin: 5px; }
    .container { padding: 8px; }
    h2 { font-size: 15px; }
    table { width: 950px !important; min-width: 950px !important; font-size: 9px !important; }
    thead th, tbody td { padding: 2px 2px !important; line-height: 1.2 !important; font-size: 9px !important; }
    thead th { padding: 4px 2px !important; font-size: 9px !important; }
    thead th:nth-child(1), tbody td:nth-child(1) { width: 25px !important; min-width: 25px !important; }
    thead th:nth-child(2), tbody td:nth-child(2) { width: 55px !important; min-width: 55px !important; }
    thead th:nth-child(3), tbody td:nth-child(3) { width: 130px !important; min-width: 130px !important; }
    thead th:nth-child(4), tbody td:nth-child(4) { width: 75px !important; min-width: 75px !important; }
    thead th:nth-child(5), tbody td:nth-child(5) { width: 65px !important; min-width: 65px !important; }
    thead th:nth-child(6), tbody td:nth-child(6) { width: 85px !important; min-width: 85px !important; }
    thead th:nth-child(7), tbody td:nth-child(7) { width: 48px !important; min-width: 48px !important; }
    thead th:nth-child(8), tbody td:nth-child(8), thead th:nth-child(9), tbody td:nth-child(9), thead th:nth-child(10), tbody td:nth-child(10) { width: 38px !important; min-width: 38px !important; }
    thead th:nth-child(11), tbody td:nth-child(11) { width: 48px !important; min-width: 48px !important; }
    thead th:nth-child(12), tbody td:nth-child(12) { width: 60px !important; min-width: 60px !important; }
    thead th:nth-child(13), tbody td:nth-child(13) { width: 48px !important; min-width: 48px !important; }
    thead th:nth-child(14), tbody td:nth-child(14) { width: 110px !important; min-width: 110px !important; }
    .btn { padding: 0 10px !important; font-size: 12px !important; height: 36px !important; }
    .btn-preview { padding: 3px 6px !important; font-size: 10px !important; white-space: nowrap !important; background-color: #FF9800 !important; }
    .btn-edit, .btn-delete, .btn-upload { height: auto !important; padding: 3px 6px !important; font-size: 10px !important; }
    .toolbar { display: -webkit-flex !important; display: flex !important; -webkit-flex-direction: row !important; flex-direction: row !important; -webkit-align-items: center !important; align-items: center !important; flex-wrap: nowrap !important; gap: 4px !important; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .toolbar .btn { height: 36px !important; line-height: 36px !important; padding: 0 10px !important; font-size: 12px !important; }
    .toolbar input[type="submit"] { height: 36px !important; padding: 0 10px !important; font-size: 13px !important; }
    .toolbar input[type="text"] { height: 36px !important; min-width: 100px !important; padding: 5px 8px !important; font-size: 13px !important; flex: 1 1 auto !important; }
    .search-form { display: -webkit-flex !important; display: flex !important; -webkit-align-items: center !important; align-items: center !important; gap: 4px !important; -webkit-flex: 1 1 auto; flex: 1 1 auto; min-width: 0; margin: 0 !important; }
}

/* 横屏模式 */
@media screen and (orientation: landscape) and (max-height: 500px) {
    body { margin: 5px; }
    .container { padding: 8px; }
    h2 { font-size: 14px; margin-bottom: 8px; }
    .header-bar { flex-direction: row !important; align-items: center !important; flex-wrap: nowrap !important; gap: 10px; }
    .toolbar { display: -webkit-flex !important; display: flex !important; -webkit-flex-direction: row !important; flex-direction: row !important; -webkit-align-items: center !important; align-items: center !important; flex-wrap: nowrap !important; gap: 6px !important; width: auto !important; overflow-x: visible !important; -webkit-overflow-scrolling: touch; -webkit-flex: 1 1 auto; flex: 1 1 auto; }
    .toolbar .btn { height: 34px !important; line-height: 34px !important; padding: 0 12px !important; font-size: 13px !important; white-space: nowrap !important; }
    .toolbar input[type="submit"] { height: 34px !important; padding: 0 12px !important; font-size: 13px !important; }
    .toolbar input[type="text"] { height: 34px !important; min-width: 120px !important; max-width: 200px !important; padding: 5px 10px !important; font-size: 13px !important; flex: 1 1 auto !important; }
    .search-form { display: -webkit-flex !important; display: flex !important; -webkit-align-items: center !important; align-items: center !important; gap: 6px !important; margin: 0 !important; }
    .header-bar > div:last-child { display: flex !important; flex-direction: row !important; align-items: center !important; gap: 8px !important; flex-wrap: nowrap !important; }
    .stats, .user-info { font-size: 11px; }
    .stats { margin-bottom: 0; }
    .table-wrapper { margin: 8px -5px; }
    table { font-size: 10px; min-width: 600px; }
    th, td { padding: 3px 2px; line-height: 1.2; font-size: 10px; }
    th { padding: 4px 3px; font-size: 10px; }
    .pagination { margin-top: 10px; }
    .pagination a, .pagination span { padding: 4px 8px; font-size: 11px; }
}

@media screen and (orientation: landscape) and (min-height: 501px) and (max-width: 768px) {
    .header-bar { flex-direction: row !important; align-items: center !important; flex-wrap: wrap !important; gap: 10px; }
    .toolbar { display: -webkit-flex !important; display: flex !important; -webkit-flex-direction: row !important; flex-direction: row !important; -webkit-align-items: center !important; align-items: center !important; flex-wrap: nowrap !important; gap: 8px !important; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .toolbar .btn { height: 36px !important; line-height: 36px !important; padding: 0 14px !important; font-size: 14px !important; }
    .toolbar input[type="submit"] { height: 36px !important; padding: 0 14px !important; font-size: 14px !important; }
    .toolbar input[type="text"] { height: 36px !important; min-width: 150px !important; max-width: none !important; -webkit-flex: 1 1 auto; flex: 1 1 auto; }
    .search-form { display: -webkit-flex !important; display: flex !important; -webkit-align-items: center !important; align-items: center !important; gap: 8px !important; margin: 0 !important; }
}

@media screen and (min-width: 769px) {
    table { table-layout: fixed; }
}
</style>
<script>
// 移动端点击单元格展开完整内容
document.addEventListener('DOMContentLoaded', function() {
    // 检测是否为触摸设备
    var isTouchDevice = 'ontouchstart' in window || navigator.maxTouchPoints > 0;
    
    if (isTouchDevice) {
        var tableCells = document.querySelectorAll('tbody td');
        tableCells.forEach(function(cell) {
            // 跳过按钮列
            if (cell.classList.contains('action-cell') || cell.querySelector('.btn, .btn-preview')) {
                return;
            }
            
            cell.addEventListener('click', function(e) {
                // 如果点击的是按钮，不处理
                if (e.target.tagName === 'BUTTON' || e.target.tagName === 'A') {
                    return;
                }
                
                var thisRow = this.closest('tr');
                
                // 移除其他行的展开状态
                document.querySelectorAll('tr.row-expanded').forEach(function(expandedRow) {
                    if (expandedRow !== thisRow) {
                        expandedRow.classList.remove('row-expanded');
                    }
                });
                
                // 切换当前行
                if (thisRow) {
                    thisRow.classList.toggle('row-expanded');
                }
            });
        });
        
        // 点击其他地方关闭展开
        document.addEventListener('click', function(e) {
            if (!e.target.closest('tbody td') || e.target.closest('.action-cell') || e.target.closest('.btn, .btn-preview')) {
                document.querySelectorAll('tr.row-expanded').forEach(function(row) {
                    row.classList.remove('row-expanded');
                });
            }
        });
    }
});
</script>
