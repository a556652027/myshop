<?php
/**
 * HTTP 響應處理工具類
 */
class ResponseHelper {
    
    /**
     * 發送 JSON 響應
     */
    public static function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header("Content-Type: application/json");
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * 發送錯誤響應
     */
    public static function error($message, $statusCode = 500) {
        self::json(["error" => $message], $statusCode);
    }
    
    /**
     * 發送成功響應
     */
    public static function success($message, $data = null) {
        $response = ["message" => $message];
        if ($data !== null) {
            $response = array_merge($response, is_array($data) ? $data : ["data" => $data]);
        }
        self::json($response, 200);
    }
    
    /**
     * 驗證並取得 JSON 輸入
     */
    public static function getJsonInput($requiredFields = []) {
        $data = json_decode(file_get_contents("php://input"), true);
        
        if (!$data) {
            self::error("無效的 JSON 格式", 400);
        }
        
        foreach ($requiredFields as $field) {
            if (!isset($data[$field])) {
                self::error("缺少必要欄位: $field", 400);
            }
        }
        
        return $data;
    }
}

