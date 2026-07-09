<?php
(!isset($_SESSION)) ? session_start() : "";
require_once('Connections/conn_db.php');
require_once('php_lib.php');

$agg = cart_session_aggregate();
$cart_line_count = $agg['lines'];
$cart_total_qty = $agg['qty'];

$p_id = isset($_GET['p_id']) ? intval($_GET['p_id']) : 0;
if ($p_id <= 0) {
    header("Location: index_p01.php");
    exit;
}

$query = "SELECT p.*, (SELECT img_file FROM product_img WHERE p_id = p.p_id LIMIT 1) AS img_file 
          FROM product p WHERE p.p_id = :p_id AND p.p_open = 1";
$stmt = $link->prepare($query);
$stmt->bindParam(':p_id', $p_id, PDO::PARAM_INT);
$stmt->execute();
$row = $stmt->fetch();

if (!$row) {
    die("[ 系統錯誤 ]：該生化組件數據已毀損或不存在。");
}

$is_digital = ($row['classid'] == 22 || $row['classid'] == 23);
$nav_type = $is_digital ? 'digital' : 'visual';
$nav_label = $is_digital ? 'digital music' : 'visual style';
$nav_label_chn = $is_digital ? '神經音景' : '生化檔案庫';

$class_map = [22 => 'neural system', 23 => 'brain stem', 2 => 'skull', 21 => 'torso'];
$class_name_en = $class_map[$row['classid']] ?? 'archive';
?>
<!DOCTYPE html>
<html lang="zh-Hant">

<head>
    <?php require_once("headfile.php"); ?>
    <link rel="stylesheet" href="assets/css/page_list.css">
    <style>
        /* ═══════════════════════════════════════════════════════
           針對 goods.php 專屬校準 (已繼承 website_p01 & page_list)
        ═══════════════════════════════════════════════════════ */

        /* 揭曉動畫：模擬圖片解密顯現的過程 */
.reveal-anim {
    animation: glitch-reveal 1.5s cubic-bezier(0.25, 0.46, 0.45, 0.94) forwards;
}

@keyframes glitch-reveal {
    0% { filter: brightness(0) contrast(5) invert(1); opacity: 0; transform: scale(0.98); }
    20% { opacity: 1; filter: brightness(2) contrast(3) hue-rotate(90deg); }
    40% { filter: brightness(0.5) contrast(1); transform: translateX(-5px); }
    60% { filter: brightness(1.5) contrast(2) sepia(1) hue-rotate(-50deg); transform: translateX(5px); }
    100% { filter: brightness(1) contrast(1); transform: scale(1) translateX(0); }
}

/* 匹配成功提示字 */
.sync-success-msg {
    color: var(--red);
    font-family: var(--font-sys);
    font-size: 12px;
    letter-spacing: 2px;
    margin-bottom: 10px;
    display: flex;
    align-items: center;
    gap: 8px;
    text-shadow: 0 0 5px var(--red);
}

.blink-dot {
    width: 8px;
    height: 8px;
    background-color: var(--red);
    border-radius: 50%;
    box-shadow: 0 0 8px var(--red);
    animation: blink 1s infinite;
}

@keyframes blink {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.2; }
}

        .goods-container {
            display: flex;
            gap: 30px;
            padding: 40px 0;
            align-items: flex-start;
            max-width: 1500px;
            margin: 0 auto;
            background: rgba(10, 10, 10, 0.7);
            backdrop-filter: blur(5px);
            padding: 30px;
            text-shadow: 0 0 5px rgba(255, 0, 0, 0.3);
        }

        /* 放大左側圖片區塊 */
        .goods-visual {
            flex: 0 0 500px;
            position: sticky;
            top: 120px;
        }

        /* 繼承 page_list.css 的 .product-img-wrap 比例，僅追加商品頁特有光影 */
        .goods-visual .product-img-wrap {
            border: 1px solid rgba(255, 0, 0, 0.3);
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
        }

        /* 資訊區 */
        .goods-info {
            flex: 1;
            padding: 40px;
            border: 1px solid rgba(255, 0, 0, 0.15);
            /* 與 page_list 的框線邏輯統一 */
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(5px);
        }

        .goods-title {
            font-family: var(--font-sys);
            font-size: 2.8rem;
            color: var(--cold-text);
            filter: var(--cold-glow);
            margin-bottom: 5px;
            letter-spacing: 4px;
            text-transform: lowercase;
        }

        .goods-price {
            color: var(--red);
            font-size: 1.2rem;
            letter-spacing: 3px;
            filter: drop-shadow(0 0 5px var(--red));
            margin-bottom: 40px;
        }

        .desc-tag {
            color: var(--red);
            font-size: 10px;
            opacity: 0.6;
            margin: 30px 0 10px;
            text-transform: uppercase;
            letter-spacing: 3px;
        }

        .product-intro,
        .goods-content {
            font-family: var(--font-chn);
            font-size: 14px;
            line-height: 2;
            color: var(--cold-text);
            opacity: 0.8;
            letter-spacing: 1px;
        }

        .goods-action {
            margin-top: 50px;
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            align-items: center;
        }

        .goods-cart-summary {
            width: 100%;
            flex-basis: 100%;
            font-family: var(--font-sys);
            font-size: 11px;
            letter-spacing: 2px;
            color: var(--cold-text);
            opacity: 0.85;
            padding: 12px 16px;
            border: 1px solid rgba(255, 0, 0, 0.2);
            background: rgba(0, 0, 0, 0.35);
        }

        .goods-cart-summary strong {
            color: var(--red);
            font-weight: 400;
            filter: drop-shadow(0 0 4px rgba(255, 0, 0, 0.35));
        }

        .goods-cart-summary a {
            color: var(--red);
            margin-left: 12px;
            text-decoration: none;
            border-bottom: 1px solid rgba(255, 0, 0, 0.35);
        }

        .goods-cart-summary a:hover {
            color: #fff;
        }

        /* 按鈕視覺統一：採用 page_list.css 中 .enter-btn 與 .pl-play 的設計語彙 */
        .btn-request {
            background: transparent;
            color: var(--cold-text);
            padding: 12px 35px;
            font-family: var(--font-sys);
            font-weight: 400;
            font-size: 12px;
            border: 1px solid rgba(255, 0, 0, 0.35);
            transition: background 0.3s, border-color 0.3s, box-shadow 0.3s, color 0.3s;
            letter-spacing: 3px;
            text-transform: uppercase;
            cursor: pointer;
        }

        .btn-request:hover {
            background: rgba(255, 0, 0, 0.12);
            color: var(--red);
            border-color: var(--red);
            box-shadow: 0 0 15px rgba(255, 0, 0, 0.3);
        }

        /* 查看購物車：弱化版按鈕，與「植入」形成主/次視覺層級 */
        .btn-view-cart {
            background: transparent;
            color: var(--red);
            padding: 12px 28px;
            font-family: var(--font-sys);
            font-size: 12px;
            border: 1px solid rgba(255,0,0,.55);
            letter-spacing: 3px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: background .25s, box-shadow .25s, color .25s;
            text-shadow: 0 0 6px var(--red);
        }
        .btn-view-cart:hover {
            background: rgba(255,0,0,.14);
            color: #fff;
            box-shadow: 0 0 16px rgba(255,0,0,.35);
        }
        .btn-view-cart .cart-count-badge {
            display: inline-block;
            background: var(--red);
            color: #000;
            font-size: 10px;
            font-weight: 700;
            padding: 1px 6px;
            letter-spacing: 0;
            min-width: 18px;
            text-align: center;
        }

        .back-link {
            color: var(--cold-text);
            opacity: 0.4;
            text-decoration: none;
            font-size: 12px;
            transition: 0.3s;
            font-family: var(--font-sys);
            letter-spacing: 1px;
        }

        .back-link:hover {
            opacity: 1;
            color: var(--red);
        }

        @media (max-width: 992px) {
            .goods-container {
                flex-direction: column;
            }

            .goods-visual {
                position: relative;
                top: 0;
                width: 100%;
                max-width: 400px;
                margin: 0 auto;
            }

            /* 強制讓 Hydra 填滿背景並置底 */
            #hydra-canvas {
                position: fixed !important;
                top: 0;
                left: 0;
                width: 100vw !important;
                height: 100vh !important;
                z-index: -99;
                /* 確保它在最底層，不遮擋文字或 Three.js */
                display: block !important;
                pointer-events: none;
                /* 防止干擾點擊 */
            }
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
    <?php require_once("navbar.php"); ?>

    <div id="page-main">
        <div id="page-list">

            <div class="list-header" style="border:none; padding-bottom:0; margin-bottom: 30px;">
                <a href="page_list.php?nav=<?= $nav_type ?>&classid=<?= $row['classid'] ?>" class="pager-link" style="border:none; padding:0; box-shadow:none;">
                    <?= $nav_label ?> <span class="list-sub-text" style="opacity: 0.45; font-size: 12px; margin-left: 8px;">( <?= $nav_label_chn ?> )</span>
                </a>
                <span style="margin: 0 10px; opacity: 0.3; color: var(--cold-text);">/</span>
                <span style="color: var(--red); opacity: 0.8; font-size: 12px; letter-spacing: 3px; font-family: var(--font-sys); text-transform: lowercase;"><?= $class_name_en ?></span>
            </div>

            <main class="goods-container">
                <div class="goods-visual">
                    <div class="product-img-wrap placeholder-box reveal-anim">
                        <img src="product_img/<?= htmlspecialchars($row['img_file'] ?? 'default.jpg') ?>"
                            class="bio-img-fill"
                            alt="<?= htmlspecialchars($row['p_name']) ?>">
                        <div class="scanline-overlay"></div>
                        <div class="frame-metadata">DATA_ID: <?= str_pad($row['p_id'], 4, '0', STR_PAD_LEFT) ?></div>
                    </div>
                </div>

                <div class="goods-info">
                    <header class="goods-header">
                        <?php if ($is_digital): ?>
                            <div class="sync-success-msg">
                                <span class="blink-dot"></span> 意識共振匹配成功：軀幹數據已解密
                            </div>
                        <?php endif; ?>
                        
                        <h1 class="goods-title"><?= htmlspecialchars($row['p_name']) ?></h1>
                        <div class="goods-price">VALUE // CR <?= number_format($row['p_price']) ?></div>
                    </header>

                    <div class="goods-body">
                        <?php if ($is_digital): ?>
                            <div class="desc-tag">// 共振頻率備份 FREQUENCY BACKUP</div>
                            <div class="pl-player" style="max-width: 350px; margin-bottom: 30px;">
                                <div class="pl-player-row">
                                    <button class="pl-play" onclick="plPlay(this,<?= $row['p_id'] ?>)">
                                        <svg class="i-play" width="11" height="13"><polygon points="0,0 11,6.5 0,13" fill="currentColor" /></svg>
                                        <svg class="i-pause" width="11" height="13" style="display:none">
                                            <rect x="0" y="0" width="4" height="13" fill="currentColor" />
                                            <rect x="7" y="0" width="4" height="13" fill="currentColor" />
                                        </svg>
                                    </button>
                                    <div class="pl-wave" id="w<?= $row['p_id'] ?>">
                                        <?php for ($w = 0; $w < 20; $w++): ?><b style="height:<?= rand(20, 80) ?>%"></b><?php endfor; ?>
                                    </div>
                                    <span class="pl-time" id="t<?= $row['p_id'] ?>">0:00</span>
                                </div>
                                <audio id="a<?= $row['p_id'] ?>" src="audio/<?= $row['p_id'] ?>.mp3" preload="none"></audio>
                            </div>
                        <?php endif; ?>

                        <div class="desc-tag">// 意識摘要 ABSTRACT</div>
                        <p class="product-intro" style="height: auto; overflow: visible;"><?= nl2br(htmlspecialchars($row['p_intro'])) ?></p>

                        <div class="desc-tag">// 物理規格 SPECIFICATIONS</div>
                        <div class="goods-content">
                            <?= $row['p_content'] ?>
                        </div>
                    </div>

                    <div class="goods-action">
                        <div id="goods-cart-summary" class="goods-cart-summary">
                            購物車狀態：<strong><?= (int) $cart_line_count ?></strong> 項品種　／　共 <strong><?= (int) $cart_total_qty ?></strong> 件
                            <a href="cart_list.php">查看貯藏槽 →</a>
                        </div>
    <form id="ajax-cart-form" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
        <input type="hidden" name="action" value="add">
        <input type="hidden" name="p_id" value="<?= $row['p_id'] ?>">
        <input type="hidden" name="ajax" value="1">

        <div class="quantity-stepper" style="border: 1px solid rgba(255,0,0,.2); display: flex; align-items: center; background: rgba(0,0,0,0.3);">
            <div class="step-btn" onclick="adjustQty(-1)" style="padding: 10px; cursor: pointer; color: var(--red); font-family: var(--font-sys);">-</div>
            <input type="number" name="qty" id="prod_qty" value="1" min="1" 
                   style="width: 40px; background: transparent; border: none; color: #fff; text-align: center; font-family: var(--font-sys);">
            <div class="step-btn" onclick="adjustQty(1)" style="padding: 10px; cursor: pointer; color: var(--red); font-family: var(--font-sys);">+</div>
        </div>

        <button type="submit" class="btn-request">
            [ 植入購物車.sys ]
        </button>
    </form>

    <!-- ② 直達購物車按鈕：加入後立刻可以跳過去 -->
    <a href="cart_list.php" class="btn-view-cart" id="btn-goto-cart">
        [ 前往貯藏槽 // view cart ]
        <span class="cart-count-badge" id="cart-badge"><?= (int)$cart_total_qty ?: '' ?></span>
    </a>

    <a href="javascript:history.back()" class="back-link">[ 斷開並返回 ]</a>
</div>

<div id="cart-notification" style="display:none; position: fixed; bottom: 40px; right: 40px; z-index: 9999;">
    <div class="sync-success-msg" style="background: rgba(0,0,0,0.8); padding: 15px; border: 1px solid var(--red);">
        <span class="blink-dot"></span> 
        <span id="notice-msg">SPECIMEN_LOGGED: 檔案已同步至神經中樞</span>
    </div>
</div>
                </div>
            </main>

            <footer class="main-footer ui-base col-12">
                <span class="footer-item">read more</span>
                <span class="footer-item">zen_seed@gmail.com</span>
                <span class="footer-item">subscribe</span>
            </footer>
        </div>
    </div>

    <script>
        window.plPlay = function(btn, id) {
            var audio = document.getElementById('a' + id);
            var wave = document.getElementById('w' + id);
            var ip = btn.querySelector('.i-play'),
                ipa = btn.querySelector('.i-pause');
            if (audio.paused) {
                audio.play().catch(function() {});
                ip.style.display = 'none';
                ipa.style.display = '';
                wave.classList.add('playing');
                audio.ontimeupdate = function() {
                    var el = document.getElementById('t' + id);
                    var m = Math.floor(audio.currentTime / 60),
                        s = String(Math.floor(audio.currentTime % 60)).padStart(2, '0');
                    if (el) el.textContent = m + ':' + s;
                };
            } else {
                audio.pause();
                ip.style.display = '';
                ipa.style.display = 'none';
                wave.classList.remove('playing');
            }
        };

        // --- 數量調整器功能 ---
function adjustQty(amount) {
    const qtyInput = document.getElementById('prod_qty');
    let currentQty = parseInt(qtyInput.value) || 1;
    currentQty += amount;
    if (currentQty < 1) currentQty = 1;
    qtyInput.value = currentQty;
}

        function applyCartStats(data) {
            const total = parseInt(data.cart_total_qty, 10) || 0;
            const lines = parseInt(data.cart_line_count, 10) || 0;
            const summary = document.getElementById('goods-cart-summary');
            if (summary) {
                summary.innerHTML = '購物車狀態：<strong>' + lines + '</strong> 項品種　／　共 <strong>' + total + '</strong> 件' +
                    ' <a href="cart_list.php">查看貯藏槽 →</a>';
            }
            // 同步更新「前往貯藏槽」按鈕上的數量徽章
            const badge = document.getElementById('cart-badge');
            if (badge) badge.textContent = total > 0 ? String(total) : '';
        }

// --- AJAX 加入購物車處理 ---
document.getElementById('ajax-cart-form').addEventListener('submit', function(e) {
    e.preventDefault(); // 攔截傳統表單跳轉

    const formData = new FormData(this);
    const notice = document.getElementById('cart-notification');
    const noticeMsg = document.getElementById('notice-msg');

    // 發送請求到 cart.php
    fetch('cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json()) // 解析 cart.php 回傳的 JSON
    .then(data => {
        applyCartStats(data);
        if (data.status === 'success') {
            const total = parseInt(data.cart_total_qty, 10) || 0;
            const lines = parseInt(data.cart_line_count, 10) || 0;
            notice.style.display = 'block';
            noticeMsg.textContent = 'SPECIMEN_LOGGED: 已同步；貯藏槽 ' + lines + ' 種標本／共 ' + total + ' 件';

            setTimeout(() => {
                notice.style.display = 'none';
            }, 3000);
        } else {
            alert('同步失敗: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('系統共振異常，請稍後再試。');
    });
});
    </script>

    <?php $js_bundle = 'lite'; require_once('js.php'); ?>
</body>

</html>