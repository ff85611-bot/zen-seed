<?php

/**
 * checkout.php — 神經傳遞結帳程序 // MEMBER CHECKOUT
 * 需登入；顯示收件人資訊 + 購物車品項（含縮圖）
 */
(!isset($_SESSION)) ? session_start() : '';
require_once('Connections/conn_db.php');
require_once('php_lib.php');

// ── 未登入：導向登入頁 ────────────────────────────
if (empty($_SESSION['member_id'])) {
    header('Location: login.php?redirect=checkout.php');
    exit;
}

// ── 讀取會員資料 ──────────────────────────────────
$mid  = (int)$_SESSION['member_id'];
$stmt = $link->prepare(
    'SELECT m_name, m_email, m_phone, m_zip, m_address FROM member WHERE m_id = ? LIMIT 1'
);
$stmt->execute([$mid]);
$member = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

// ── 購物車同步（N+1 修正版）──────────────────────
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    $pids = array_filter(array_map(fn($c) => (int)$c['p_id'], $_SESSION['cart']));
    if ($pids) {
        $ph   = implode(',', array_fill(0, count($pids), '?'));
        $sync = $link->prepare("SELECT p_id, p_price, p_name FROM product WHERE p_id IN ($ph)");
        $sync->execute(array_values($pids));
        $dbMap = [];
        // 修正原先 fetch 遺漏與格式問題
        while ($r = $sync->fetch(PDO::FETCH_ASSOC)) {
            $dbMap[(int)$r['p_id']] = $r;
        }
        foreach ($_SESSION['cart'] as &$c) {
            $pid = (int)$c['p_id'];
            if (isset($dbMap[$pid])) {
                $c['p_price'] = $dbMap[$pid]['p_price'];
                $c['p_name']  = $dbMap[$pid]['p_name'];
            }
        }
        unset($c);
    }
}

$cart = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
$agg  = cart_session_aggregate($cart);

// ── 撈商品縮圖 ────────────────────────────────────
$imgMap = [];
if (!empty($cart)) {
    $pids = array_filter(array_map(fn($c) => (int)$c['p_id'], $cart));
    if ($pids) {
        $ph  = implode(',', array_fill(0, count($pids), '?'));
        
        // 🛠️ 修正處：將 img_file 改為 MIN(img_file) AS img_file
        $ims = $link->prepare(
            "SELECT p_id, MIN(img_file) AS img_file FROM product_img
             WHERE p_id IN ($ph)
             GROUP BY p_id"
        );
        
        $ims->execute(array_values($pids));
        while ($r = $ims->fetch(PDO::FETCH_ASSOC)) {
            if (!isset($imgMap[(int)$r['p_id']])) {
                $imgMap[(int)$r['p_id']] = $r['img_file'];
            }
        }
    }
}

// ── 結帳 POST（送出訂單與軀幹傳輸）─────────────────────────
$orderSuccess = false;
$orderError   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['submit_order'])) {
    $recv_name    = trim((string)($_POST['recv_name']    ?? ''));
    $recv_phone   = trim((string)($_POST['recv_phone']   ?? ''));
    $recv_zip     = trim((string)($_POST['recv_zip']     ?? ''));
    $recv_address = trim((string)($_POST['recv_address'] ?? ''));

    if ($recv_name === '' || $recv_phone === '' || $recv_address === '') {
        $orderError = '[ 請填寫收件人姓名、電話與地址 ]';
    } elseif ($agg['qty'] <= 0) {
        $orderError = '[ 購物車無品項，無法結帳 ]';
    } else {

        // 啟動主神經交易協定
        $link->beginTransaction();
        try {
            // 1. 寫入訂單主表
            $insOrder = $link->prepare(
                'INSERT INTO orders
                 (member_id, recv_name, recv_phone, recv_zip, recv_address, total, status, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, "pending", NOW())'
            );
            $insOrder->execute([
                $mid,
                $recv_name,
                $recv_phone,
                $recv_zip,
                $recv_address,
                $agg['subtotal']
            ]);
            $orderId = (int)$link->lastInsertId();

            // 2. 準備寫入訂單明細與神經資產庫
            $insItem = $link->prepare(
                'INSERT INTO order_items (order_id, p_id, p_name, p_price, qty)
                 VALUES (?, ?, ?, ?, ?)'
            );

            // 🌟 核心整合：將外星軀幹資產正式傳輸至該 ID 軀幹之資料庫操作
            $insAsset = $link->prepare(
                'INSERT INTO neural_inventory (member_id, p_id, qty, order_id, status, acquired_at)
                 VALUES (?, ?, ?, ?, "active", NOW())'
            );

            foreach ($cart as $item) {
                $productId = (int)$item['p_id'];
                $quantity  = (int)$item['qty'];

                // 寫入訂單明細
                $insItem->execute([
                    $orderId,
                    $productId,
                    $item['p_name'],
                    (float)$item['p_price'],
                    $quantity,
                ]);

                // 寫入神經資產庫（達成傳輸綁定到該會員 ID）
                $insAsset->execute([
                    $mid,
                    $productId,
                    $quantity,
                    $orderId
                ]);
            }

            // 提交所有交易變更
            $link->commit();

            $_SESSION['cart'] = [];       // 釋放購物車暫存節點
            $_SESSION['last_order_id'] = $orderId;
            $orderSuccess = true;
        } catch (\Throwable $e) {
            // 發生共振異常，全部回滾
            $link->rollBack();
            $orderError = '[ 系統異常，訂單與資產傳輸失敗。請稍後再試 ]';
            error_log('checkout error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-Hant">

<head>
    <?php require_once('headfile.php'); ?>
    <link rel="stylesheet" href="assets/css/page_list.css">
    <style>
        /* ==========================================================================
   🧬 BIO-SYSTEM ACCESS TERMINAL - CHECKOUT STYLES (INTEGRATED)
   ========================================================================== */

        /* ── 結帳專屬網格佈局 ── */
        .co-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            /* 加大間距讓畫面呼吸 */
            align-items: start;
            max-width: 1200px;
            margin: 0 auto;
        }

        @media (max-width: 860px) {
            .co-grid {
                grid-template-columns: 1fr;
                gap: 24px;
            }
        }

        /* ── 面板共用設定 (繼承 auth-panel 風格) ── */
        .co-form-panel,
        .co-order-panel {
            background: rgba(8, 8, 8, 0.92);
            border: 1px solid rgba(255, 0, 0, 0.25);
            backdrop-filter: blur(8px);
            padding: 40px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 0 30px rgba(0, 0, 0, 0.5);
        }

        /* 掃描線底紋 (對齊 auth.css) */
        .co-form-panel::after,
        .co-order-panel::after {
            content: '';
            position: absolute;
            inset: 0;
            background: repeating-linear-gradient(0deg,
                    transparent, transparent 2px,
                    rgba(255, 0, 0, .02) 2px, rgba(255, 0, 0, .02) 4px);
            pointer-events: none;
            z-index: 0;
        }

        .co-panel-inner {
            position: relative;
            z-index: 1;
        }

        /* ── 標題與標籤 ── */
        .co-panel-tag {
            font-size: 12px;
            /* 從 9px 提升 */
            letter-spacing: 4px;
            color: var(--red);
            opacity: 0.65;
            margin-bottom: 8px;
            text-transform: uppercase;
        }

        .co-panel-title {
            font-family: var(--font-sys);
            font-size: 1.35rem;
            /* 加大並對齊 auth-title */
            font-weight: 300;
            letter-spacing: 3px;
            color: var(--cold-text);
            filter: var(--cold-glow);
            text-transform: lowercase;
            margin-bottom: 32px;
            border-bottom: 1px solid rgba(255, 0, 0, .2);
            padding-bottom: 16px;
        }

        /* ── 表單欄位 ── */
        .co-field {
            margin-bottom: 24px;
        }

        .co-label {
            display: block;
            font-family: var(--font-sys);
            font-size: 13px;
            /* 從 9px 提升 */
            letter-spacing: 2px;
            color: var(--cold-text);
            opacity: 0.85;
            /* 提高對比度 */
            margin-bottom: 10px;
        }

        .co-input {
            width: 100%;
            background: rgba(0, 0, 0, 0.75);
            /* 對齊 auth-input */
            border: 1px solid rgba(255, 0, 0, 0.25);
            color: var(--cold-text);
            font-family: var(--font-sys);
            font-size: 15px;
            /* 從 12px 提升，確保輸入舒適 */
            letter-spacing: 1.5px;
            padding: 14px 16px;
            /* 加大點擊範圍 */
            outline: none;
            transition: all .25s ease-in-out;
        }

        .co-input:focus {
            border-color: var(--red);
            box-shadow: 0 0 12px rgba(255, 0, 0, .25);
            background: rgba(255, 0, 0, 0.02);
        }

        .co-input::placeholder {
            opacity: 0.4;
            /* 從 0.28 提升，避免看不見 */
            color: var(--cold-text);
        }

        /* 讓姓名與電話等短欄位可以在大螢幕並排，手機版自動換行 */
        .co-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        /* 會員預填提示 */
        .co-prefill-note {
            font-size: 12px;
            /* 從 9px 提升 */
            letter-spacing: 2px;
            color: var(--red);
            opacity: 0.5;
            margin-bottom: 24px;
        }

        /* ── 送出按鈕 (完全對齊 auth-submit) ── */
        .co-submit {
            width: 100%;
            margin-top: 16px;
            background: transparent;
            border: 1px solid var(--red);
            color: var(--red);
            font-family: var(--font-sys);
            font-size: 14px;
            /* 加大字體 */
            letter-spacing: 4px;
            text-transform: uppercase;
            padding: 16px;
            transition: all .25s;
            text-shadow: 0 0 6px var(--red);
        }

        .co-submit:hover:not(:disabled) {
            background: rgba(255, 0, 0, 0.15);
            color: #fff;
            box-shadow: 0 0 20px rgba(255, 0, 0, 0.3);
        }

        .co-submit:disabled {
            opacity: 0.3;
            border-color: rgba(255, 0, 0, 0.3);
            text-shadow: none;
        }

        /* ── 狀態訊息 (對齊 auth-error / auth-success) ── */
        .co-error {
            font-family: var(--font-sys);
            font-size: 14px;
            color: #ffffff;
            letter-spacing: 1px;
            padding: 14px 16px;
            border-left: 3px solid var(--red);
            background: rgba(255, 0, 0, 0.12);
            margin-bottom: 24px;
            text-shadow: 0 0 5px rgba(255, 0, 0, 0.5);
            line-height: 1.6;
        }

        .co-success {
            font-family: var(--font-sys);
            font-size: 15px;
            color: #ffffff;
            letter-spacing: 1px;
            padding: 20px 24px;
            border-left: 3px solid #39ff14;
            text-shadow: 0 0 5px rgba(57, 255, 20, 0.5);
            margin-bottom: 24px;
            line-height: 1.8;
        }

        /* ── 訂單商品列表 ── */
        .co-order-list {
            width: 100%;
            margin-bottom: 16px;
        }

        .co-item {
            display: flex;
            align-items: center;
            /* 改為置中對齊 */
            gap: 16px;
            padding: 16px 0;
            border-bottom: 1px solid rgba(255, 0, 0, .15);
        }

        .co-item:last-child {
            border-bottom: none;
        }

        .co-thumb-wrap {
            flex-shrink: 0;
            width: 64px;
            /* 加大縮圖 */
            height: 64px;
            border: 1px solid rgba(255, 0, 0, .25);
            overflow: hidden;
            position: relative;
            background: #050505;
        }

        .co-thumb {
            width: 100%;
            height: 100%;
            object-fit: cover;
            filter: grayscale(80%) contrast(110%);
            opacity: 0.85;
        }

        .co-thumb-scanline {
            position: absolute;
            inset: 0;
            background: repeating-linear-gradient(0deg,
                    transparent, transparent 1px,
                    rgba(0, 0, 0, .4) 1px, rgba(0, 0, 0, .4) 2px);
            pointer-events: none;
        }

        .co-item-info {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .co-item-name {
            font-size: 15px;
            /* 從 11px 提升 */
            letter-spacing: 1.5px;
            color: var(--cold-text);
            margin-bottom: 6px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .co-item-meta {
            font-size: 13px;
            /* 從 10px 提升 */
            letter-spacing: 1px;
            color: var(--red);
            opacity: 0.7;
        }

        .co-item-sub {
            flex-shrink: 0;
            font-size: 15px;
            /* 從 11px 提升 */
            letter-spacing: 1px;
            color: var(--cold-text);
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        /* ── 總計區塊 ── */
        .co-total-bar {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            padding: 24px 0 8px;
            margin-top: 8px;
            border-top: 1px solid rgba(255, 0, 0, .3);
        }

        .co-total-label {
            font-size: 14px;
            /* 從 10px 提升 */
            letter-spacing: 3px;
            color: var(--red);
            opacity: 0.8;
        }

        .co-total-value {
            font-size: 22px;
            /* 從 16px 提升，強化總金額視覺 */
            letter-spacing: 2px;
            color: var(--red);
            text-shadow: 0 0 10px rgba(255, 0, 0, 0.4);
            font-variant-numeric: tabular-nums;
            font-weight: 500;
        }

        .co-empty {
            font-family: var(--font-chn);
            font-size: 15px;
            /* 從 13px 提升 */
            color: var(--cold-text);
            opacity: 0.6;
            letter-spacing: 2px;
            padding: 32px 0;
            text-align: center;
        }

        /* 結帳成功時的整頁訊息 */
        .co-success-shell {
            max-width: 600px;
            margin: 0 auto;
        }

        .co-id-bar {
            font-size: 11px;
            /* 從 9px 提升 */
            letter-spacing: 3px;
            color: var(--red);
            opacity: 0.3;
            text-align: right;
            margin-top: 24px;
        }
    </style>
</head>

<body>
    <canvas id="hydra-canvas"></canvas>
    <div id="custom-pointer">
        <svg width="28" height="28" viewBox="0 0 24 24">
            <path d="M2 2L22 10L12 12L10 22L2 2Z" fill="var(--red)" stroke="#000" stroke-width="0.5" />
        </svg>
    </div>

    <a href="index_p01.php" class="site-logo">zen seed</a>
    <?php require_once('navbar.php'); ?>

    <div id="page-main">
        <div id="page-list">
            <header class="list-header cart-list-header">
                <h1 class="cart-page-title" style="margin:0;">
                    checkout // 結帳程序
                </h1>
            </header>

            <main class="cart-main-shell">
                <div class="cart-scanline" aria-hidden="true"></div>
                <div class="cart-scan-beam" aria-hidden="true"></div>
                <div class="cart-panel-inner">

                    <?php if ($orderSuccess): ?>
                        <div class="co-success-shell">
                            <div class="co-success">
                                ✓ 訂單已成功傳輸至神經主幹。<br>
                                訂單編號：<strong>#<?= str_pad($_SESSION['last_order_id'] ?? 0, 6, '0', STR_PAD_LEFT) ?></strong><br>
                                <strong>外星軀幹資產已成功同步至節點 ID: <?= str_pad($mid, 6, '0', STR_PAD_LEFT) ?></strong><br>
                                系統將以電磁波回傳確認訊號至你的信號路由。
                            </div>
                            <div class="cart-footer-links">
                                <a class="cart-back" href="index_p01.php">[ 返回主神經幹 ]</a>
                            </div>
                        </div>

                    <?php elseif ($agg['qty'] <= 0): ?>
                        <p class="cart-empty">
                            貯藏槽為空。請先至
                            <a href="cart_list.php" style="color:var(--red);">神經貯藏</a>
                            確認品項後再啟動結帳程序。
                        </p>

                    <?php else: ?>
                        <?php if ($orderError): ?>
                            <div class="co-error"><?= htmlspecialchars($orderError) ?></div>
                        <?php endif; ?>

                        <form method="post" action="checkout.php">
                            <input type="hidden" name="submit_order" value="1">

                            <div class="co-grid">

                                <div class="co-form-panel">
                                    <div class="co-panel-inner">
                                        <div class="co-panel-tag">// biomechanical_delivery — recipient_data</div>
                                        <div class="co-panel-title">收件人資訊 // recipient info</div>

                                        <?php if (!empty($member['m_name']) || !empty($member['m_phone'])): ?>
                                            <div class="co-prefill-note">
                                                // 已自動帶入會員資料，可直接修改
                                            </div>
                                        <?php endif; ?>

                                        <div class="co-field">
                                            <label class="co-label" for="recv_name">
                                                entity_name // 收件人姓名 <span style="color:var(--red);">*</span>
                                            </label>
                                            <input class="co-input" type="text" id="recv_name" name="recv_name"
                                                placeholder="full name" maxlength="50" required
                                                value="<?= htmlspecialchars($member['m_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        </div>

                                        <div class="co-field">
                                            <label class="co-label" for="recv_phone">
                                                comm_signal // 聯絡電話 <span style="color:var(--red);">*</span>
                                            </label>
                                            <input class="co-input" type="tel" id="recv_phone" name="recv_phone"
                                                placeholder="09xx-xxxxxx" maxlength="20" required
                                                value="<?= htmlspecialchars($member['m_phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        </div>

                                        <div class="co-field">
                                            <label class="co-label" for="recv_zip">
                                                sector_code // 郵遞區號
                                            </label>
                                            <div class="co-row">
                                                <input class="co-input" type="text" id="recv_zip" name="recv_zip"
                                                    placeholder="000" maxlength="10"
                                                    value="<?= htmlspecialchars($member['m_zip'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                <div></div>
                                            </div>
                                        </div>

                                        <div class="co-field">
                                            <label class="co-label" for="recv_address">
                                                node_location // 配送地址 <span style="color:var(--red);">*</span>
                                            </label>
                                            <input class="co-input" type="text" id="recv_address" name="recv_address"
                                                placeholder="city / district / street / no." maxlength="200" required
                                                value="<?= htmlspecialchars($member['m_address'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                        </div>

                                        <div class="co-id-bar">
                                            MEMBER_ID: <?= str_pad($mid, 6, '0', STR_PAD_LEFT) ?>
                                            // SESSION: <?= strtoupper(substr(session_id(), 0, 12)) ?>
                                        </div>

                                        <button class="co-submit" type="submit">
                                            transmit order // 確認送出
                                        </button>
                                    </div>
                                </div>

                                <div class="co-order-panel">
                                    <div class="co-panel-inner">
                                        <div class="co-panel-tag">// neural_cargo — order_manifest</div>
                                        <div class="co-panel-title">
                                            訂單摘要 // order manifest
                                            <span style="font-size:10px;opacity:.4;letter-spacing:2px;">
                                                （<?= (int)$agg['lines'] ?> 種 / <?= (int)$agg['qty'] ?> 件）
                                            </span>
                                        </div>

                                        <div class="co-order-list">
                                            <?php foreach ($cart as $item):
                                                $pid   = (int)($item['p_id'] ?? 0);
                                                $pname = htmlspecialchars($item['p_name'] ?? '', ENT_QUOTES, 'UTF-8');
                                                $pp    = (float)($item['p_price'] ?? 0);
                                                $pq    = (int)($item['qty'] ?? 0);
                                                $lsub  = $pp * $pq;
                                                $imgF  = $imgMap[$pid] ?? '';
                                            ?>
                                                <div class="co-item">
                                                    <div class="co-thumb-wrap">
                                                        <?php if ($imgF): ?>
                                                            <img src="product_img/<?= htmlspecialchars($imgF, ENT_QUOTES, 'UTF-8') ?>"
                                                                class="co-thumb"
                                                                alt="<?= $pname ?>"
                                                                onerror="this.src='product_img/default.jpg'">
                                                        <?php else: ?>
                                                            <div style="width:100%;height:100%;display:flex;align-items:center;
                                                            justify-content:center;color:rgba(255,0,0,.3);
                                                            font-size:18px;">?</div>
                                                        <?php endif; ?>
                                                        <div class="co-thumb-scanline"></div>
                                                    </div>

                                                    <div class="co-item-info">
                                                        <div class="co-item-name"><?= $pname ?></div>
                                                        <div class="co-item-meta">
                                                            CR <?= number_format($pp) ?> × <?= $pq ?>
                                                        </div>
                                                    </div>

                                                    <div class="co-item-sub">
                                                        CR <?= number_format($lsub) ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>

                                        <div class="co-total-bar">
                                            <span class="co-total-label">TOTAL</span>
                                            <span class="co-total-value">CR <?= number_format($agg['subtotal']) ?></span>
                                        </div>

                                        <div class="co-id-bar" style="margin-top:12px;">
                                            // 運費與稅金另計 — 待金流模組串接
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </form>

                        <div class="cart-footer-links" style="margin-top:28px;">
                            <a class="cart-back" href="cart_list.php">← 返回購物車</a>
                            <a class="cart-back" href="index_p01.php">返回主神經幹</a>
                        </div>

                    <?php endif; ?>

                </div>
            </main>
        </div>
    </div>

    <?php $js_bundle = 'lite';
    require_once('js.php'); ?>
</body>

</html>