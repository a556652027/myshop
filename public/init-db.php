<?php
/**
 * 資料庫初始化腳本
 * 用於自動建立資料表和預設資料
 * 
 * 訪問方式: http://localhost:8080/init-db.php
 * 或通過命令行: php /var/www/html/init-db.php
 */

// 在 Docker 環境中，app 目錄掛載在 /var/www/html/app
// 嘗試多個路徑以支援不同環境
$dbPath1 = __DIR__ . "/app/Core/Database.php";  // Docker 環境
$dbPath2 = __DIR__ . "/../app/Core/Database.php"; // 本地開發環境

if (file_exists($dbPath1)) {
    require_once $dbPath1;
} elseif (file_exists($dbPath2)) {
    require_once $dbPath2;
} else {
    die("錯誤: 找不到 Database.php 檔案。嘗試的路徑: $dbPath1 和 $dbPath2\n");
}

// 如果是通過瀏覽器訪問，輸出 HTML
$isWeb = isset($_SERVER['HTTP_HOST']);

if ($isWeb) {
    header('Content-Type: text/html; charset=utf-8');
    echo "<!DOCTYPE html><html><head><meta charset='UTF-8'><title>資料庫初始化</title></head><body><pre>";
}

try {
    $conn = Database::connect();
    
    echo "開始初始化資料庫...\n";
    
    // 讀取 SQL 檔案（嘗試多個路徑）
    $sqlFile1 = __DIR__ . "/../init.sql";
    $sqlFile2 = __DIR__ . "/init.sql";
    
    $sqlFile = null;
    if (file_exists($sqlFile1)) {
        $sqlFile = $sqlFile1;
    } elseif (file_exists($sqlFile2)) {
        $sqlFile = $sqlFile2;
    } else {
        // 如果找不到 SQL 檔案，直接執行 SQL 語句
        $sql = "
        CREATE DATABASE IF NOT EXISTS myshop DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
        USE myshop;
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(255) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) NOT NULL DEFAULT 'user',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            price INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            total_amount INT NOT NULL,
            status VARCHAR(50) NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS order_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id INT NOT NULL,
            product_id INT,
            product_name VARCHAR(255) NOT NULL,
            price INT NOT NULL,
            quantity INT NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
    }
    
    if ($sqlFile) {
        $sql = file_get_contents($sqlFile);
    }
    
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
                strpos($conn->error, 'Duplicate entry') === false &&
                strpos($conn->error, 'Unknown database') === false) {
                echo "警告: " . $conn->error . "\n";
            }
        }
    }
    
    // 確保使用正確的資料庫
    $conn->select_db('myshop');
    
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
    
    if ($isWeb) {
        echo "\n<a href='admin.html'>前往登入頁面</a>";
        echo "</pre></body></html>";
    }
    
} catch (Exception $e) {
    echo "錯誤: " . $e->getMessage() . "\n";
    if ($isWeb) {
        echo "</pre></body></html>";
    }
    exit(1);
}

