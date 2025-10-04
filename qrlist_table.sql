-- データベース選択（必要に応じて調整）
USE suginotify_imaiapps_qr_dbv2;

-- QRコード一覧テーブル
CREATE TABLE IF NOT EXISTS qrlist_table (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    owner_id    BIGINT UNSIGNED NULL,     -- 投稿者（user_table.id）任意
    store       VARCHAR(100)  NOT NULL,
    isbn        CHAR(13)      NOT NULL,   -- 13桁の数字（ハイフンなし）
    memo        TEXT          NULL,

    -- 生成列：ISBN からURLを常に自動生成（アプリ側での生成・更新は不要）
    url         VARCHAR(255) GENERATED ALWAYS AS (
                    CONCAT('https://app.bsap.jp/bookstore/page?corp=1&type=product&id=', isbn)
                ) STORED,

    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (id),

    -- インデックス
    KEY idx_qr_created_at (created_at),
    KEY idx_qr_isbn (isbn),
    KEY idx_qr_store_created (store, created_at),

    -- 制約
    CONSTRAINT chk_qr_isbn CHECK (isbn REGEXP '^[0-9]{13}$'),
    CONSTRAINT fk_qr_owner FOREIGN KEY (owner_id) REFERENCES user_table(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB
  DEFAULT CHARSET = utf8mb4
  COLLATE = utf8mb4_0900_ai_ci;
