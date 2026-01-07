<?php
/**
 * 資料庫初始化腳本
 * 用於自動建立資料表和預設資料
 */

require_once __DIR__ . "/app/Core/Database.php";
require_once __DIR__ . "/app/Core/SessionHelper.php";

try {
    $conn = Database::connect();
    
    echo "開始初始化資料庫...\n";
    
    // 讀取 SQL 檔案
    $sqlFile = __DIR__ . "/init.sql";
    if (!file_exists($sqlFile)) {
        throw new Exception("找不到 init.sql 檔案");
    }
    
    $sql = file_get_contents($sqlFile);
    
    // 分割 SQL 語句（以分號分隔）
    $statements = array_filter(
        array_map('trim', explode(';', $sql)),
        function($stmt) {
            return !empty($stmt) && !preg_match('/^--/', $stmt);
        }
    );
    
    // 執行每個 SQL 語句
    foreach ($statements as $statement) {
        if (empty(trim($statement))) {
            continue;
        }
        
        // 移除註解
        $statement = preg_replace('/--.*$/m', '', $statement);
        $statement = trim($statement);
        
        if (empty($statement)) {
            continue;
        }
        
        if (!$conn->query($statement)) {
            // 如果是表已存在的錯誤，忽略
            if (strpos($conn->error, 'already exists') === false && 
                strpos($conn->error, 'Duplicate entry') === false) {
                echo "警告: " . $conn->error . "\n";
            }
        }
    }
    
    // 檢查並生成 admin 密碼 hash（如果需要）
    $stmt = $conn->prepare("SELECT password FROM users WHERE email = 'admin@test.com'");
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "\n✓ 資料庫初始化完成！\n";
        echo "✓ Admin 帳號已存在\n";
        echo "\n預設登入資訊：\n";
        echo "  帳號: admin@test.com\n";
        echo "  密碼: admin123\n";
    } else {
        // 如果沒有 admin 帳號，建立一個
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (email, password, role) VALUES (?, ?, ?)");
        $role = 'admin';
        $stmt->bind_param("sss", $email, $hashedPassword, $role);
        $email = 'admin@test.com';
        $stmt->execute();
        
        echo "\n✓ 資料庫初始化完成！\n";
        echo "✓ 已建立預設 admin 帳號\n";
        echo "\n預設登入資訊：\n";
        echo "  帳號: admin@test.com\n";
        echo "  密碼: admin123\n";
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "錯誤: " . $e->getMessage() . "\n";
    exit(1);
}

