# MyShop - 全端迷你電商專案

這是一個用 **PHP + MySQL + 原生 JS** 打造的迷你全端電商系統，包含：

- 使用者登入 / 登出
- 後台管理（CRUD 商品）
- 前台購物頁面 + 簡單購物車
- Admin / User 權限控制
- JSON API 與前端 fetch 呼叫

專案目標：面試展示全端能力，Demo 可直接操作。

---

## 專案結構

myshop/
│
├─ public/ 前端頁面 + api.php
│ ├─ index.html 登入頁
│ ├─ admin.html 後台管理頁
│ ├─ shop.html 前台購物頁
│ └─ logout.php 登出
│
├─ app/ 控制器 / 後端邏輯
│ ├─ AuthController.php
│ └─ ProductController.php
│
├─ app/Core/ 核心設定
│ └─ Database.php MySQL 連線設定
│
└─ README.md 專案說明

---

## 環境需求

### 方式一：使用 Docker（推薦）

- Docker Desktop（Windows/Mac）或 Docker Engine（Linux）
- 瀏覽器支援 fetch（Chrome/Edge/Firefox）

### 方式二：使用 XAMPP

- XAMPP（含 Apache + MySQL）
- PHP 7.4 以上
- MySQL 5.7 以上
- 瀏覽器支援 fetch（Chrome/Edge/Firefox）

---

## 安裝 / 開發流程

### 方式一：使用 Docker（推薦）

#### 1. 啟動專案

```bash
# 進入專案目錄
cd myshop

# 啟動 Docker 容器
docker-compose up -d
```

#### 2. 初始化資料庫

```bash
# 執行資料庫初始化腳本
docker-compose exec web php /var/www/html/init-db.php
```

或者直接訪問：
```
http://localhost:8080/init-db.php
```

#### 3. 訪問應用程式

- 首頁：`http://localhost:8080/index.html`
- 後台管理：`http://localhost:8080/admin.html`
- 前台購物頁：`http://localhost:8080/shop.html`

#### 4. 停止專案

```bash
# 停止容器（保留數據）
docker-compose stop

# 停止並刪除容器（保留數據）
docker-compose down

# 停止並刪除容器和數據（⚠️ 會清空所有數據）
docker-compose down -v
```

### 方式二：使用 XAMPP

#### 1. 安裝 XAMPP

下載並安裝 XAMPP：https://www.apachefriends.org/

#### 2. 放置專案

將 `myshop` 資料夾放到 `xampp/htdocs/` 目錄

#### 3. 啟動服務

在 XAMPP Control Panel 啟動 Apache 和 MySQL

#### 4. 初始化資料庫

**方法 A：使用初始化腳本（推薦）**

```bash
# 在專案根目錄執行
php init-db.php
```

或訪問：`http://localhost/myshop/init-db.php`

**方法 B：手動建立資料庫**

1. 打開 phpMyAdmin：`http://localhost/phpmyadmin`
2. 建立資料庫 `myshop`，字符集選擇 `utf8mb4_unicode_ci`
3. 執行 `init.sql` 檔案中的 SQL 語句

#### 5. 訪問應用程式

- 首頁：`http://localhost/myshop/public/index.html`
- 後台管理：`http://localhost/myshop/public/admin.html`
- 前台購物頁：`http://localhost/myshop/public/shop.html`  

---

## 資料庫操作

### 資料庫配置

#### Docker 環境

資料庫配置檔案：`config/database.php`

```php
return [
    "host" => "db",        // Docker 容器名稱
    "user" => "root",
    "pass" => "root",
    "db"   => "myshop",
    "port" => 3306
];
```

**連接資訊：**
- 主機：`localhost`（從本機連接）
- 端口：`3307`（映射到容器內的 3306）
- 用戶名：`root`
- 密碼：`root`
- 資料庫：`myshop`

#### XAMPP 環境

修改 `config/database.php`：

```php
return [
    "host" => "localhost",
    "user" => "root",
    "pass" => "",          // XAMPP 預設密碼為空
    "db"   => "myshop",
    "port" => 3306
];
```

### 資料庫初始化

#### 完整初始化（推薦）

執行 `init-db.php` 會自動：
1. 建立所有必要的資料表（users, products, orders, order_items）
2. 建立預設管理員帳號
3. 顯示登入資訊

**Docker 環境：**
```bash
docker-compose exec web php /var/www/html/init-db.php
```

**XAMPP 環境：**
```bash
php init-db.php
```

#### 僅建立訂單表

如果已經有 users 和 products 表，但缺少訂單相關表：

```bash
# Docker 環境
docker-compose exec web php /var/www/html/create-orders-table.php

# XAMPP 環境
php create-orders-table.php
```

### 資料庫備份

#### Docker 環境

```bash
# 備份整個資料庫
docker-compose exec db mysqldump -uroot -proot myshop > backup.sql

# 備份特定表
docker-compose exec db mysqldump -uroot -proot myshop users products orders order_items > backup.sql

# 備份並壓縮
docker-compose exec db mysqldump -uroot -proot myshop | gzip > backup.sql.gz
```

#### XAMPP 環境

```bash
# 使用命令行
mysqldump -uroot -p myshop > backup.sql

# 或使用 phpMyAdmin
# 1. 打開 http://localhost/phpmyadmin
# 2. 選擇 myshop 資料庫
# 3. 點擊「匯出」標籤
# 4. 選擇「快速」或「自訂」方式
# 5. 點擊「執行」
```

### 資料庫還原

#### Docker 環境

```bash
# 還原資料庫
docker-compose exec -T db mysql -uroot -proot myshop < backup.sql

# 還原壓縮的備份
gunzip < backup.sql.gz | docker-compose exec -T db mysql -uroot -proot myshop
```

#### XAMPP 環境

```bash
# 使用命令行
mysql -uroot -p myshop < backup.sql

# 或使用 phpMyAdmin
# 1. 打開 http://localhost/phpmyadmin
# 2. 選擇 myshop 資料庫
# 3. 點擊「匯入」標籤
# 4. 選擇備份檔案
# 5. 點擊「執行」
```

### 查看資料庫內容

#### Docker 環境

```bash
# 進入 MySQL 命令行
docker-compose exec db mysql -uroot -proot myshop

# 查看所有表
SHOW TABLES;

# 查看用戶
SELECT * FROM users;

# 查看商品
SELECT * FROM products;

# 查看訂單
SELECT * FROM orders;

# 查看訂單明細
SELECT * FROM order_items;
```

#### XAMPP 環境

使用 phpMyAdmin：`http://localhost/phpmyadmin`

### 重置資料庫

⚠️ **警告：此操作會刪除所有數據！**

#### Docker 環境

```bash
# 方法一：刪除 Volume 並重新初始化
docker-compose down -v
docker-compose up -d
docker-compose exec web php /var/www/html/init-db.php

# 方法二：直接刪除並重建資料庫
docker-compose exec db mysql -uroot -proot -e "DROP DATABASE IF EXISTS myshop; CREATE DATABASE myshop DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
docker-compose exec web php /var/www/html/init-db.php
```

#### XAMPP 環境

```bash
# 刪除並重建資料庫
mysql -uroot -p -e "DROP DATABASE IF EXISTS myshop; CREATE DATABASE myshop DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php init-db.php
```

### 資料庫結構

專案包含以下資料表：

1. **users** - 用戶表
   - id, email, password, role, created_at

2. **products** - 商品表
   - id, name, price, created_at, updated_at

3. **orders** - 訂單表
   - id, user_id, total_amount, status, created_at

4. **order_items** - 訂單明細表
   - id, order_id, product_id, product_name, price, quantity, created_at

### 常見問題

#### 問題 1：無法連接到資料庫

**Docker 環境：**
- 確認容器正在運行：`docker-compose ps`
- 檢查資料庫容器日誌：`docker-compose logs db`
- 確認配置檔案路徑正確

**XAMPP 環境：**
- 確認 MySQL 服務已啟動
- 檢查 `config/database.php` 中的連接資訊
- 確認資料庫 `myshop` 已建立

#### 問題 2：資料表不存在

執行初始化腳本：
```bash
# Docker
docker-compose exec web php /var/www/html/init-db.php

# XAMPP
php init-db.php
```

#### 問題 3：忘記管理員密碼

重置管理員密碼：

```sql
-- 進入 MySQL
USE myshop;

-- 更新密碼（新密碼：admin123）
UPDATE users 
SET password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi' 
WHERE email = 'admin@test.com';
```

或重新執行初始化腳本（會檢查並建立 admin 帳號）

#### 問題 4：中文亂碼

確保：
1. 資料庫字符集為 `utf8mb4`
2. 連接時設置字符集（已在 `Database.php` 中處理）
3. 檔案編碼為 UTF-8 無 BOM

---

## 初始帳號

| 帳號           | 密碼      | 權限  |
|----------------|-----------|-------|
| admin@test.com  | admin123 | admin |

> 密碼已用 `password_hash` 加密，請勿直接修改資料庫

---

## 功能列表

### 後台（Admin Panel）
- 新增商品
- 修改商品
- 刪除商品
- 商品列表
- 登出功能

### 前台（Shop Page）
- 商品列表
- 加入購物車
- 刪除購物車商品
- 結帳提示（簡單 alert）

---

## 面試 Demo 建議流程

1. 開啟 `admin.html` 登入 admin 帳號
2. 新增幾個商品
3. 修改或刪除商品
4. 打開 `shop.html`，展示購物車操作
5. 登出並回登入頁

---

## 專案結構（更新）

myshop/
│
├─ public/ 前端頁面 + API
│ ├─ index.html 首頁
│ ├─ admin.html 管理員登入頁
│ ├─ admin-panel.html 後台管理頁
│ ├─ shop.html 前台購物頁
│ ├─ api.php API 端點
│ ├─ common.js 通用提示框組件
│ └─ logout.php 登出
│
├─ app/ 控制器 / 後端邏輯
│ ├─ Controllers/
│ │ ├─ AuthController.php 認證控制器
│ │ ├─ ProductController.php 商品控制器
│ │ └─ OrderController.php 訂單控制器
│ └─ Core/ 核心類
│   ├─ Database.php 資料庫連線
│   ├─ BaseController.php 基礎控制器
│   ├─ SessionHelper.php Session 管理
│   ├─ ResponseHelper.php 響應處理
│   └─ ConfigHelper.php 配置管理
│
├─ config/ 配置檔案
│ └─ database.php 資料庫配置
│
├─ init-db.php 資料庫初始化腳本
├─ create-orders-table.php 建立訂單表腳本
├─ init.sql SQL 初始化檔案
├─ docker-compose.yml Docker 配置
├─ Dockerfile Docker 映像檔配置
└─ README.md 專案說明

---

## 注意事項

- 所有檔案請 **UTF-8 無 BOM**，避免亂碼
- 瀏覽器建議用 Chrome / Edge
- 如果換電腦開發，只需搬 `myshop` 資料夾與 SQL 備份
- Docker 環境的數據存儲在 Docker Volume 中，刪除容器不會刪除數據
- 使用 `docker-compose down -v` 才會刪除數據

---

## 技術棧

- **後端**：PHP 8.2
- **資料庫**：MySQL 8
- **前端**：原生 JavaScript (ES6+)
- **容器化**：Docker & Docker Compose
- **Web 伺服器**：Apache (Docker) 或 XAMPP

---
