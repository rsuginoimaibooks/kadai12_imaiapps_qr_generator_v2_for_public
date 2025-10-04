-- データベース作成
USE suginotify_imaiapps_qr_dbv2;

-- ユーザーテーブル作成
-- 文字コード/エンジンは明示
CREATE TABLE IF NOT EXISTS user_table (
    id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_name    VARCHAR(100)    NOT NULL,                 -- 表示名（100あれば十分）
    lid          VARCHAR(64)     NOT NULL,                 -- ログインID（英数4–16想定）
    lpw          VARCHAR(255)    NOT NULL,                 -- パスワードハッシュ
    role         ENUM('user','admin') NOT NULL DEFAULT 'user', -- 権限（将来の管理画面用）
    status       ENUM('active','locked','deleted') NOT NULL DEFAULT 'active', -- ロック/退会など
    created_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login_at TIMESTAMP NULL DEFAULT NULL,             -- 直近ログイン（任意）
    failed_count  INT UNSIGNED NOT NULL DEFAULT 0,         -- 連続失敗回数（任意）
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_lid (lid),
    KEY idx_user_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
