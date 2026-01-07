<?php
require_once __DIR__ . "/../Core/BaseController.php";

class AuthController extends BaseController {

    public static function login($email, $password) {
        return self::execute(function() use ($email, $password) {
            SessionHelper::start();
            $conn = Database::connect();

            $stmt = self::prepareStmt($conn, "SELECT * FROM users WHERE email = ?", "s", [$email]);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            if (!$user || !password_verify($password, $user["password"])) {
                http_response_code(401);
                return ["error" => "帳號或密碼錯誤"];
            }

            $_SESSION["user"] = [
                "id" => $user["id"],
                "email" => $user["email"],
                "role" => $user["role"]
            ];

            return ["message" => "登入成功"];
        });
    }

    public static function register($email, $password) {
        return self::execute(function() use ($email, $password) {
            $conn = Database::connect();
            
            // 檢查 email 是否已存在
            $stmt = self::prepareStmt($conn, "SELECT id FROM users WHERE email = ?", "s", [$email]);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows > 0) {
                http_response_code(400);
                return ["error" => "此 email 已被註冊"];
            }
            
            // 加密密碼並新增使用者
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $role = "user";
            
            $stmt = self::prepareStmt($conn, "INSERT INTO users (email, password, role) VALUES (?, ?, ?)", "sss", [$email, $hashedPassword, $role]);
            
            if (!$stmt->execute()) {
                http_response_code(500);
                return ["error" => "註冊失敗，請稍後再試"];
            }
            
            return ["message" => "註冊成功"];
        });
    }

    public static function me() {
        return self::execute(function() {
            return SessionHelper::getUser();
        });
    }
}
