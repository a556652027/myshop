<?php
require_once __DIR__ . "/../Core/BaseController.php";

class ProductController extends BaseController {

    public static function index() {
        return self::execute(function() {
            $conn = Database::connect();
            $result = $conn->query("SELECT * FROM products");
            if (!$result) {
                throw new Exception("查詢商品失敗：" . $conn->error);
            }
            return $result->fetch_all(MYSQLI_ASSOC);
        });
    }

    public static function create($name, $price) {
        return self::execute(function() use ($name, $price) {
            self::requireAdmin();
            $conn = Database::connect();
            $stmt = self::prepareStmt($conn, "INSERT INTO products (name, price) VALUES (?, ?)", "si", [$name, $price]);
            
            if (!$stmt->execute()) {
                throw new Exception("商品新增失敗：" . $conn->error);
            }
            
            return ["message" => "商品新增成功"];
        });
    }

    public static function update($id, $name, $price) {
        return self::execute(function() use ($id, $name, $price) {
            self::requireAdmin();
            $conn = Database::connect();
            $stmt = self::prepareStmt($conn, "UPDATE products SET name=?, price=? WHERE id=?", "sii", [$name, $price, $id]);
            
            if (!$stmt->execute()) {
                throw new Exception("商品修改失敗：" . $conn->error);
            }
            
            if ($stmt->affected_rows === 0) {
                http_response_code(404);
                return ["error" => "找不到要修改的商品"];
            }
            
            return ["message" => "商品修改成功"];
        });
    }

    public static function delete($id) {
        return self::execute(function() use ($id) {
            self::requireAdmin();
            $conn = Database::connect();
            $stmt = self::prepareStmt($conn, "DELETE FROM products WHERE id=?", "i", [$id]);
            
            if (!$stmt->execute()) {
                throw new Exception("商品刪除失敗：" . $conn->error);
            }
            
            if ($stmt->affected_rows === 0) {
                http_response_code(404);
                return ["error" => "找不到要刪除的商品"];
            }
            
            return ["message" => "商品刪除成功"];
        });
    }
}
