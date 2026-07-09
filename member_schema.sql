-- ================================================================
-- zen seed — 會員系統資料庫結構
-- 執行前請確認目標資料庫已存在（USE your_db;）
-- ================================================================

-- ── 會員主表 ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `member` (
    `m_id`       INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `m_account`  VARCHAR(30)     NOT NULL COMMENT '登入帳號（唯一）',
    `m_password` VARCHAR(255)    NOT NULL COMMENT 'bcrypt hash',
    `m_name`     VARCHAR(50)     DEFAULT  '' COMMENT '顯示名稱 / 真實姓名',
    `m_email`    VARCHAR(100)    DEFAULT  '',
    `m_phone`    VARCHAR(20)     DEFAULT  '',
    `m_zip`      VARCHAR(10)     DEFAULT  '' COMMENT '郵遞區號',
    `m_address`  VARCHAR(200)    DEFAULT  '' COMMENT '預設配送地址',
    `m_created`  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`m_id`),
    UNIQUE KEY `uk_account` (`m_account`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── 訂單主表 ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `orders` (
    `order_id`     INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `member_id`    INT UNSIGNED    NOT NULL,
    `recv_name`    VARCHAR(50)     NOT NULL COMMENT '收件人姓名',
    `recv_phone`   VARCHAR(20)     NOT NULL,
    `recv_zip`     VARCHAR(10)     DEFAULT '',
    `recv_address` VARCHAR(200)    NOT NULL,
    `total`        DECIMAL(10,2)   NOT NULL DEFAULT 0,
    `status`       ENUM('pending','paid','shipped','done','cancelled')
                                   NOT NULL DEFAULT 'pending',
    `created_at`   DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`order_id`),
    KEY `idx_member` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── 訂單明細表 ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `order_items` (
    `item_id`  INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `order_id` INT UNSIGNED    NOT NULL,
    `p_id`     INT UNSIGNED    NOT NULL,
    `p_name`   VARCHAR(100)    NOT NULL COMMENT '下單當時商品名稱（快照）',
    `p_price`  DECIMAL(10,2)   NOT NULL COMMENT '下單當時單價（快照）',
    `qty`      SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`item_id`),
    KEY `idx_order` (`order_id`),
    KEY `idx_product` (`p_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ================================================================
-- 備用：加入 cart 資料庫表（若要持久化購物車到 DB）
-- 此表已在 cart.php 中被使用（db_cart_add_or_increment 等函式）
-- ================================================================
CREATE TABLE IF NOT EXISTS `cart` (
    `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `member_id` INT UNSIGNED NOT NULL,
    `p_id`      INT UNSIGNED NOT NULL,
    `qty`       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_member_product` (`member_id`, `p_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
