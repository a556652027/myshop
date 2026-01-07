<?php
/**
 * 配置檔案路徑查找工具類
 */
class ConfigHelper {
    
    /**
     * 查找配置檔案路徑
     * @param string $configFile 配置檔案名稱（如 database.php）
     * @param array $possiblePaths 可能的相對路徑陣列
     * @return string 配置檔案絕對路徑
     * @throws Exception 如果找不到配置檔案
     */
    public static function findConfigPath($configFile, $possiblePaths = []) {
        // 如果沒有提供路徑，使用預設路徑
        if (empty($possiblePaths)) {
            $possiblePaths = [
                __DIR__ . "/../../config/$configFile",
                __DIR__ . "/../../../config/$configFile",
            ];
        }
        
        foreach ($possiblePaths as $path) {
            $realPath = realpath($path);
            if ($realPath !== false && file_exists($realPath)) {
                return $realPath;
            }
            
            // 如果 realpath 失敗，直接檢查檔案是否存在
            if (file_exists($path)) {
                return $path;
            }
        }
        
        throw new Exception("配置檔案不存在: $configFile。嘗試的路徑: " . implode(", ", $possiblePaths));
    }
}

