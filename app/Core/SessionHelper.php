<?php
/**
 * Session 管理工具類
 */
class SessionHelper {
    
    /**
     * 啟動 Session（如果尚未啟動）
     */
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * 取得當前使用者資訊
     */
    public static function getUser() {
        self::start();
        return $_SESSION["user"] ?? null;
    }
    
    /**
     * 檢查是否為管理員
     */
    public static function isAdmin() {
        $user = self::getUser();
        return $user && isset($user["role"]) && $user["role"] === "admin";
    }
    
    /**
     * 檢查是否已登入
     */
    public static function isLoggedIn() {
        return self::getUser() !== null;
    }
    
    /**
     * 取得使用者 ID
     */
    public static function getUserId() {
        $user = self::getUser();
        return $user["id"] ?? null;
    }
}

