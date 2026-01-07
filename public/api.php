<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);

// 先載入核心類（錯誤處理需要用到）
// 在 Docker 環境中，app 目錄掛載在 /var/www/html/app
$appPath = file_exists(__DIR__ . "/app") ? __DIR__ . "/app" : __DIR__ . "/../app";
require_once $appPath . "/Core/ResponseHelper.php";
require_once $appPath . "/Core/SessionHelper.php";
require_once $appPath . "/Core/Database.php";
require_once $appPath . "/Controllers/AuthController.php";
require_once $appPath . "/Controllers/ProductController.php";
require_once $appPath . "/Controllers/OrderController.php";

// 設置錯誤處理
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) {
        return false;
    }
    
    $fatalErrors = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
    if (in_array($errno, $fatalErrors)) {
        ResponseHelper::error("伺服器錯誤: $errstr", 500);
    }
    return false;
});

set_exception_handler(function($exception) {
    ResponseHelper::error("伺服器錯誤: " . $exception->getMessage(), 500);
});

header("Content-Type: application/json");
$method = $_SERVER["REQUEST_METHOD"];

// 路由處理函數
function handleRoute($method, $param, $callback) {
    global $method;
    if ($_SERVER["REQUEST_METHOD"] === $method && isset($_GET[$param])) {
        try {
            // 重置狀態碼
            http_response_code(200);
            $result = $callback();
            // 取得當前狀態碼（如果 Controller 已設置）
            $statusCode = http_response_code();
            if ($statusCode === false) {
                $statusCode = 200;
            }
            // 如果結果包含錯誤且狀態碼仍為 200，設置為 500
            if (is_array($result) && isset($result["error"]) && $statusCode === 200) {
                $statusCode = 500;
            }
            ResponseHelper::json($result, $statusCode);
        } catch (Exception $e) {
            ResponseHelper::error($e->getMessage(), 500);
        }
    }
}

// 診斷端點
if ($method === "GET" && isset($_GET["debug"])) {
    try {
        require_once __DIR__ . "/../app/Core/ConfigHelper.php";
        $configPath = ConfigHelper::findConfigPath("database.php", [
            __DIR__ . "/config/database.php",
            __DIR__ . "/../config/database.php",
        ]);
        $config = require $configPath;
        
        $dbStatus = "未測試";
        $dbError = null;
        try {
            $conn = Database::connect();
            $dbStatus = "連線成功";
            $conn->close();
        } catch (Exception $e) {
            $dbStatus = "連線失敗";
            $dbError = $e->getMessage();
        }
        
        ResponseHelper::json([
            "status" => "診斷資訊",
            "config_path" => $configPath,
            "database_status" => $dbStatus,
            "database_error" => $dbError,
            "php_version" => PHP_VERSION,
        ]);
    } catch (Exception $e) {
        ResponseHelper::error("診斷失敗: " . $e->getMessage(), 500);
    }
}

// 商品列表
handleRoute("GET", "products", function() {
    return ProductController::index();
});

// 註冊
handleRoute("POST", "register", function() {
    $data = ResponseHelper::getJsonInput(["email", "password"]);
    return AuthController::register($data["email"], $data["password"]);
});

// 登入
handleRoute("POST", "login", function() {
    $data = ResponseHelper::getJsonInput(["email", "password"]);
    return AuthController::login($data["email"], $data["password"]);
});

// 取得當前使用者
handleRoute("GET", "me", function() {
    return AuthController::me();
});

// 新增商品
handleRoute("POST", "addProduct", function() {
    $data = ResponseHelper::getJsonInput(["name", "price"]);
    return ProductController::create($data["name"], $data["price"]);
});

// 修改商品
handleRoute("POST", "updateProduct", function() {
    $data = ResponseHelper::getJsonInput(["id", "name", "price"]);
    return ProductController::update($data["id"], $data["name"], $data["price"]);
});

// 刪除商品
handleRoute("POST", "deleteProduct", function() {
    $data = ResponseHelper::getJsonInput(["id"]);
    return ProductController::delete($data["id"]);
});

// 建立訂單
handleRoute("POST", "createOrder", function() {
    $data = ResponseHelper::getJsonInput(["items"]);
    if (!is_array($data["items"]) || empty($data["items"])) {
        ResponseHelper::error("請提供訂單商品項目", 400);
    }
    $userId = SessionHelper::getUserId();
    return OrderController::create($data["items"], $userId);
});

// 取得訂單列表
handleRoute("GET", "orders", function() {
    $userId = isset($_GET["userId"]) ? intval($_GET["userId"]) : null;
    
    // 如果是管理員且未指定 userId，查看所有訂單
    if (SessionHelper::isAdmin() && !isset($_GET["userId"])) {
        $userId = null;
    } elseif (!$userId && SessionHelper::isLoggedIn()) {
        $userId = SessionHelper::getUserId();
    }
    
    return OrderController::index($userId);
});

// 取得訂單明細
handleRoute("GET", "orderItems", function() {
    if (!isset($_GET["orderId"])) {
        ResponseHelper::error("請提供 orderId", 400);
    }
    return OrderController::getItems(intval($_GET["orderId"]));
});

// 刪除訂單
handleRoute("POST", "deleteOrder", function() {
    if (!SessionHelper::isAdmin()) {
        ResponseHelper::error("無權限，僅管理員可刪除訂單", 403);
    }
    $data = ResponseHelper::getJsonInput(["id"]);
    return OrderController::delete($data["id"]);
});

// 404
ResponseHelper::error("API not found", 404);
