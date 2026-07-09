<?php
(!isset($_SESSION)) ? session_start() : "";
require_once('Connections/conn_db.php');
require_once('php_lib.php');

// ---------------------------------------------------------
// [ 核心同步程序 ]：一次批次查詢取得最新價格與名稱，避免 N+1 問題
// ---------------------------------------------------------
if (isset($_SESSION['cart']) && is_array($_SESSION['cart']) && !empty($_SESSION['cart'])) {
    // 收集所有 p_id
    $pids = array_map(fn($c) => (int)$c['p_id'], $_SESSION['cart']);
    $pids = array_filter($pids); // 移除 0
    if ($pids) {
        $placeholders = implode(',', array_fill(0, count($pids), '?'));
        $sync_stmt = $link->prepare(
            "SELECT p_id, p_price, p_name FROM product WHERE p_id IN ($placeholders)"
        );
        $sync_stmt->execute(array_values($pids));
        // 建立 id => row 索引，O(1) 更新
        $db_map = [];
        while ($db_row = $sync_stmt->fetch(PDO::FETCH_ASSOC)) {
            $db_map[(int)$db_row['p_id']] = $db_row;
        }
        foreach ($_SESSION['cart'] as &$c_item) {
            $pid = (int)$c_item['p_id'];
            if (isset($db_map[$pid])) {
                $c_item['p_price'] = $db_map[$pid]['p_price'];
                $c_item['p_name']  = $db_map[$pid]['p_name'];
            }
        }
        unset($c_item); // 安全斷開參照指標
    }
}

$cart = isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
$agg = cart_session_aggregate($cart);
$line_count = $agg['lines'];
$total_qty = $agg['qty'];
$subtotal = $agg['subtotal'];
?>
<!DOCTYPE html>
<html lang="zh-Hant">

<head>
    <?php require_once('headfile.php'); ?>
    <link rel="stylesheet" href="assets/css/page_list.css">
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
                <h1 class="cart-page-title" style="margin:0;">neural cart // 神經貯藏</h1>
            </header>

            <main class="cart-main-shell">
                <div class="cart-scanline" aria-hidden="true"></div>
                <div class="cart-scan-beam" aria-hidden="true"></div>
                <div class="cart-panel-inner">
                    <div id="cart-stats-bar" class="cart-stats-bar">
                        品項 <?= (int) $line_count ?> 種　｜　總件數 <?= (int) $total_qty ?> 件<?php if ($total_qty > 0): ?>　｜　小計 CR <?= number_format($subtotal) ?><?php endif; ?>
                    </div>

                    <div id="cart-table-wrap">
                        <?php if ($line_count === 0): ?>
                            <p class="cart-empty">貯藏槽為空。請從商品頁 [ 植入購物車.sys ] 同步標本。</p>
                        <?php else: ?>
                            <table class="cart-table">
                                <thead>
                                    <tr>
                                        <th>標本</th>
                                        <th class="num">單價</th>
                                        <th class="num" style="text-align:center;">數量</th>
                                        <th class="num">小計</th>
                                        <th class="num cart-remove-cell"></th>
                                    </tr>
                                </thead>
                                <tbody id="cart-tbody">
                                    <?php foreach ($cart as $item):
                                        $pid = (int) ($item['p_id'] ?? 0);
                                        $name = htmlspecialchars($item['p_name'] ?? '', ENT_QUOTES, 'UTF-8');
                                        $pq = (int) ($item['qty'] ?? 0);
                                        $pp = (float) ($item['p_price'] ?? 0);
                                        $line = $pp * $pq;
                                    ?>
                                        <tr data-pid="<?= $pid ?>">
                                            <td><a href="goods.php?p_id=<?= $pid ?>"><?= $name ?></a></td>
                                            <td class="num">CR <?= number_format($pp) ?></td>
                                            <td class="cart-qty-cell">
                                                <div class="cart-qty-inner">
                                                    <button type="button" class="cart-txt-btn cart-step" data-pid="<?= $pid ?>" data-delta="-1" aria-label="減少">[ − ]</button>
                                                    <span class="cart-qty-val"><?= $pq ?></span>
                                                    <button type="button" class="cart-txt-btn cart-step" data-pid="<?= $pid ?>" data-delta="1" aria-label="增加">[ + ]</button>
                                                </div>
                                            </td>
                                            <td class="num cart-line-sub" data-pid="<?= $pid ?>">CR <?= number_format($line) ?></td>
                                            <td class="cart-remove-cell">
                                                <button type="button" class="cart-txt-btn cart-remove" data-pid="<?= $pid ?>">REMOVE</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="cart-total-row">
                                        <td colspan="4">TOTAL</td>
                                        <td class="num" id="cart-grand-total">CR <?= number_format($subtotal) ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        <?php endif; ?>
                    </div>

                    <div class="cart-footer-links">
                        <a class="cart-back" href="index_p01.php">[ 返回主神經幹 ]</a>
                        <a class="cart-checkout" href="checkout.php">[ 啟動結帳程序 // INITIATE CHECKOUT ]</a>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        (function() {
            function fmtCR(n) {
                var x = Math.round(Number(n) || 0);
                return 'CR ' + x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            }

            function updateStatsBar(data) {
                var el = document.getElementById('cart-stats-bar');
                if (!el) return;
                var lines = parseInt(data.cart_line_count, 10) || 0;
                var qty = parseInt(data.cart_total_qty, 10) || 0;
                var sub = Number(data.cart_subtotal) || 0;
                var t = '品項 ' + lines + ' 種　｜　總件數 ' + qty + ' 件';
                if (qty > 0) t += '　｜　小計 ' + fmtCR(sub);
                el.textContent = t;
            }

            function rowByPid(pid) {
                return document.querySelector('#cart-tbody tr[data-pid="' + pid + '"]');
            }

            function postCart(fd) {
                fd.append('ajax', '1');
                return fetch('cart.php', {
                    method: 'POST',
                    body: fd
                }).then(function(r) {
                    return r.json();
                });
            }

            function renderEmptyCart() {
                var wrap = document.getElementById('cart-table-wrap');
                if (wrap) wrap.innerHTML = '<p class="cart-empty">貯藏槽為空。請從商品頁 [ 植入購物車.sys ] 同步標本。</p>';
            }
            var wrap = document.getElementById('cart-table-wrap');
            if (!wrap) return;
            wrap.addEventListener('click', function(e) {
                var step = e.target.closest('.cart-step');
                if (step) {
                    var pid = parseInt(step.getAttribute('data-pid'), 10);
                    var delta = parseInt(step.getAttribute('data-delta'), 10) || 0;
                    var tr = rowByPid(pid);
                    if (!tr) return;
                    var qtyEl = tr.querySelector('.cart-qty-val');
                    var cur = parseInt(qtyEl.textContent, 10) || 1;
                    var next = Math.max(1, cur + delta);
                    var fd = new FormData();
                    fd.append('action', 'update');
                    fd.append('p_id', String(pid));
                    fd.append('qty', String(next));
                    postCart(fd).then(function(data) {
                        if (data.status !== 'success') {
                            alert(data.message || '更新失敗');
                            return;
                        }
                        qtyEl.textContent = String(data.qty != null ? data.qty : next);
                        var lineTd = tr.querySelector('.cart-line-sub');
                        if (lineTd && data.line_subtotal != null) lineTd.textContent = fmtCR(data.line_subtotal);
                        var gt = document.getElementById('cart-grand-total');
                        if (gt) gt.textContent = fmtCR(data.cart_subtotal);
                        updateStatsBar(data);
                    }).catch(function() {
                        alert('連線異常');
                    });
                    return;
                }
                var rm = e.target.closest('.cart-remove');
                if (rm) {
                    var pid2 = parseInt(rm.getAttribute('data-pid'), 10);
                    var fd2 = new FormData();
                    fd2.append('action', 'remove');
                    fd2.append('p_id', String(pid2));
                    postCart(fd2).then(function(data) {
                        if (data.status !== 'success') {
                            alert(data.message || '移除失敗');
                            return;
                        }
                        var tr2 = rowByPid(pid2);
                        if (tr2) tr2.remove();
                        var gt2 = document.getElementById('cart-grand-total');
                        if (gt2) gt2.textContent = fmtCR(data.cart_subtotal);
                        updateStatsBar(data);
                        if ((parseInt(data.cart_line_count, 10) || 0) === 0) renderEmptyCart();
                    }).catch(function() {
                        alert('連線異常');
                    });
                }
            });
        })();
    </script>
    <?php $js_bundle = 'lite';
    require_once('js.php'); ?>
</body>

</html>