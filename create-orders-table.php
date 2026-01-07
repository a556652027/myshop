<?php
/**
 * 快速建立 orders 和 order_items 表的腳本
 * 如果已經執行過 init-db.php 但沒有 orders 表，可以使用這個腳本
 */

require_once __DIR__ . "/app/Core/Database.php";

try {
    $conn = Database::connect();
    
    echo "開始建立訂單相關資料表...\n\n";
    
    // 建立 orders 表
    $sql1 = "CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        total_amount INT NOT NULL,
        status VARCHAR(50) NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql1)) {
        echo "✓ orders 表建立成功\n";
    } else {
        echo "⚠ orders 表建立失敗: " . $conn->error . "\n";
    }
    
    // 建立 order_items 表
    $sql2 = "CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT,
        product_name VARCHAR(255) NOT NULL,
        price INT NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
        FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    if ($conn->query($sql2)) {
        echo "✓ order_items 表建立成功\n";
    } else {
        echo "⚠ order_items 表建立失敗: " . $conn->error . "\n";
    }
    
    $conn->close();
    
    echo "\n完成！現在可以正常使用結帳功能了。\n";
    
} catch (Exception $e) {
    echo "錯誤: " . $e->getMessage() . "\n";
    exit(1);
}

