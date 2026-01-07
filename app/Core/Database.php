<?php
require_once __DIR__ . "/ConfigHelper.php";

class Database {
    public static function connect() {
        $configPath = ConfigHelper::findConfigPath("database.php", [
            __DIR__ . "/../../config/database.php",
            __DIR__ . "/../../../config/database.php",
        ]);
        
        $config = require $configPath;
        
        if (!is_array($config)) {
            throw new Exception("配置檔案格式錯誤，應返回陣列");
        }
        
        $required = ["host", "user", "pass", "db", "port"];
        $missing = array_diff($required, array_keys($config));
        if (!empty($missing)) {
            throw new Exception("配置檔案缺少必要欄位: " . implode(", ", $missing));
        }

        $conn = new mysqli($config["host"], $config["user"], $config["pass"], $config["db"], $config["port"]);
        if ($conn->connect_error) {
            throw new Exception("資料庫連線失敗: " . $conn->connect_error);
        }
        $conn->set_charset("utf8mb4");
        return $conn;
    }
}
