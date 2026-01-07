<?php
require_once __DIR__ . "/SessionHelper.php";
require_once __DIR__ . "/ResponseHelper.php";
require_once __DIR__ . "/Database.php";

/**
 * 基礎 Controller 類
 * 提供公共方法和錯誤處理
 */
class BaseController {
    
    /**
     * 檢查管理員權限
     * @throws Exception 如果無權限
     */
    protected static function requireAdmin() {
        if (!SessionHelper::isAdmin()) {
            http_response_code(403);
            throw new Exception("無權限");
        }
    }
    
    /**
     * 準備並執行 SQL 語句
     * @param mysqli $conn 資料庫連線
     * @param string $sql SQL 語句
     * @param string $types 參數類型字串（如 "si"）
     * @param array $params 參數陣列
     * @return mysqli_stmt 準備好的語句
     * @throws Exception 如果準備失敗
     */
    protected static function prepareStmt($conn, $sql, $types = "", $params = []) {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            throw new Exception("準備 SQL 語句失敗：" . $conn->error);
        }
        
        if (!empty($types) && !empty($params)) {
            // 使用 call_user_func_array 来正确处理引用传递
            $refs = [];
            foreach ($params as $key => $value) {
                $refs[$key] = &$params[$key];
            }
            call_user_func_array([$stmt, 'bind_param'], array_merge([$types], $refs));
        }
        
        return $stmt;
    }
    
    /**
     * 執行並處理錯誤
     * @param callable $callback 要執行的回調函數
     * @return mixed 回調函數的返回值
     */
    protected static function execute($callback) {
        try {
            return $callback();
        } catch (Exception $e) {
            http_response_code(500);
            return ["error" => $e->getMessage()];
        }
    }
}

