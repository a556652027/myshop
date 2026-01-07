<?php
require_once __DIR__ . "/../Core/BaseController.php";

class OrderController extends BaseController {

    public static function create($items, $userId = null) {
        return self::execute(function() use ($items, $userId) {
            $conn = Database::connect();
            $conn->begin_transaction();
            
            try {
                // 計算總金額
                $totalAmount = array_sum(array_map(function($item) {
                    return $item['price'] * ($item['quantity'] ?? 1);
                }, $items));
                
                // 建立訂單主記錄
                $stmt = self::prepareStmt($conn, "INSERT INTO orders (user_id, total_amount, status) VALUES (?, ?, 'completed')", "ii", [$userId, $totalAmount]);
                $stmt->execute();
                $orderId = $conn->insert_id;
                
                // 建立訂單明細
                $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)");
                if (!$stmt) {
                    throw new Exception("準備 SQL 語句失敗：" . $conn->error);
                }
                
                foreach ($items as $item) {
                    $productId = $item['id'] ?? null;
                    $productName = $item['name'];
                    $price = $item['price'];
                    $quantity = $item['quantity'] ?? 1;
                    
                    $stmt->bind_param("iisii", $orderId, $productId, $productName, $price, $quantity);
                    $stmt->execute();
                }
                
                $conn->commit();
                
                return [
                    "message" => "訂單建立成功",
                    "order_id" => $orderId,
                    "total_amount" => $totalAmount
                ];
                
            } catch (Exception $e) {
                $conn->rollback();
                throw $e;
            }
        });
    }

    public static function index($userId = null) {
        return self::execute(function() use ($userId) {
            $conn = Database::connect();
            
            if ($userId) {
                $stmt = self::prepareStmt($conn, "SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC", "i", [$userId]);
                $stmt->execute();
                $result = $stmt->get_result();
            } else {
                $result = $conn->query("SELECT * FROM orders ORDER BY created_at DESC");
            }
            
            if (!$result) {
                throw new Exception("查詢訂單失敗：" . $conn->error);
            }
            
            return $result->fetch_all(MYSQLI_ASSOC);
        });
    }

    public static function getItems($orderId) {
        return self::execute(function() use ($orderId) {
            $conn = Database::connect();
            $stmt = self::prepareStmt($conn, "SELECT * FROM order_items WHERE order_id = ?", "i", [$orderId]);
            $stmt->execute();
            
            $result = $stmt->get_result();
            if (!$result) {
                throw new Exception("查詢訂單明細失敗：" . $conn->error);
            }
            
            return $result->fetch_all(MYSQLI_ASSOC);
        });
    }

    public static function delete($orderId) {
        return self::execute(function() use ($orderId) {
            $conn = Database::connect();
            
            // 檢查訂單是否存在
            $stmt = self::prepareStmt($conn, "SELECT id FROM orders WHERE id = ?", "i", [$orderId]);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows === 0) {
                http_response_code(404);
                return ["error" => "找不到要刪除的訂單"];
            }
            
            // 刪除訂單（由於外鍵 CASCADE，order_items 會自動刪除）
            $stmt = self::prepareStmt($conn, "DELETE FROM orders WHERE id = ?", "i", [$orderId]);
            
            if (!$stmt->execute()) {
                throw new Exception("刪除訂單失敗：" . $conn->error);
            }
            
            if ($stmt->affected_rows === 0) {
                http_response_code(404);
                return ["error" => "找不到要刪除的訂單"];
            }
            
            return ["message" => "訂單刪除成功"];
        });
    }
}

