<?php
(!isset($_SESSION)) ? session_start() : "";
require_once('Connections/conn_db.php');
require_once('php_lib.php');

$classid    = isset($_GET['classid']) ? intval($_GET['classid']) : 22;
$nav_from   = isset($_GET['nav'])     ? $_GET['nav']             : 'digital';
$is_digital = ($nav_from === 'digital');

$maxRows_rs  = ($classid == 22 || $classid == 23) ? 99 : 3;
$pageNum_rs  = isset($_GET['pageNum_rs']) ? intval($_GET['pageNum_rs']) : 0;
$startRow_rs = $pageNum_rs * $maxRows_rs;

$queryFirst = "SELECT p.*,
               (SELECT img_file FROM product_img WHERE p_id = p.p_id LIMIT 1) AS img_file
               FROM product p
               WHERE p.p_open = 1 AND p.classid = $classid
               ORDER BY p.p_id ASC";

$all_rs        = $link->query($queryFirst);
$totalRows_rs  = $all_rs->rowCount();
$totalPages_rs = ceil($totalRows_rs / $maxRows_rs) - 1;

$query   = sprintf("%s LIMIT %d, %d", $queryFirst, $startRow_rs, $maxRows_rs);
$pList01 = $link->query($query);

$class_map = [
    22 => ['name' => '神經系統', 'en' => 'neural system'],
    23 => ['name' => '腦幹',     'en' => 'brain stem'],
     2 => ['name' => '頭殼',     'en' => 'skull'],
    21 => ['name' => '軀幹',     'en' => 'torso'],
];
$cls_info  = $class_map[$classid] ?? ['name' => '檔案庫', 'en' => 'archive'];
$nav_label = $is_digital ? 'digital music ( 神經音景 )' : 'visual style ( 生化檔案庫 )';
?>
<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <?php require_once("headfile.php"); ?>
    <link rel="stylesheet" href="assets/css/page_list.css">
</head>
<body>

<canvas id="hydra-canvas"></canvas>
<div id="overlay-ui"></div>

<div id="custom-pointer">
    <svg width="28" height="28" viewBox="0 0 24 24">
        <path d="M2 2L22 10L12 12L10 22L2 2Z" fill="#ff0000" stroke="#000" stroke-width="0.5"/>
    </svg>
</div>

<a href="index_p01.php" class="site-logo">zen seed</a>
<?php require_once("navbar.php"); ?>

<div id="page-main">
<div id="page-list">

    <header class="list-header">
        <h1 class="list-page-title">
            <?= htmlspecialchars($cls_info['en']) ?>
            <span class="list-sub-text">( <?= htmlspecialchars($cls_info['name']) ?> )</span>
        </h1>
    </header>

    <?php if ($is_digital): ?>
    <div class="pl-audio-banner">
        <div class="pl-audio-wave" aria-hidden="true">
            <span></span><span></span><span></span>
            <span></span><span></span><span></span><span></span>
        </div>
        <div class="pl-audio-banner-body">
            <span class="pl-audio-tag">// blind frequency test</span>
            <p>視覺數據已屏蔽。聆聽片刻，感受共振——解鎖後選擇你的組件。</p>
        </div>
        <div class="pl-audio-cue">listen → reveal</div>
    </div>
    <?php endif; ?>

    <main class="product-list-container">
    <?php if ($totalRows_rs > 0): ?>
    <div class="product-grid">

    <?php while ($row = $pList01->fetch()):
        $pid      = $row['p_id'];
        $link_url = "goods.php?p_id={$pid}&nav=" . urlencode($nav_from) . "&classid={$classid}";
    ?>
        <article class="product-card">

        <?php if ($is_digital): ?>
            <!-- 盲測卡片：圖片隱藏，聽滿 15 秒才解鎖連結 -->
            <div class="product-img-wrap placeholder-box encrypted-box">
                <div class="audio-visualizer" aria-hidden="true">
                    <span style="animation-delay:.1s"></span>
                    <span style="animation-delay:.3s"></span>
                    <span style="animation-delay:.2s"></span>
                    <span style="animation-delay:.5s"></span>
                    <span style="animation-delay:.4s"></span>
                </div>
                <div class="scanline-overlay"></div>
                <div class="frame-metadata">SIGNAL_ID_<?= str_pad($pid, 3, '0', STR_PAD_LEFT) ?></div>
            </div>

            <div class="product-meta">
                <h2 class="product-name">unknown frequency</h2>
                <p class="product-intro encrypted-text">視覺數據已屏蔽。請先播放頻率樣本。</p>

                <div class="pl-player">
                    <span class="pl-player-tag">// pure signal — <?= str_pad($pid, 3, '0', STR_PAD_LEFT) ?></span>
                    <div class="pl-player-row">
                        <button class="pl-play" onclick="plPlay(this,<?= $pid ?>)" aria-label="播放">
                            <svg class="i-play"  width="11" height="13" viewBox="0 0 11 13"><polygon points="0,0 11,6.5 0,13" fill="currentColor"/></svg>
                            <svg class="i-pause" width="11" height="13" viewBox="0 0 11 13" style="display:none"><rect x="0" y="0" width="4" height="13" fill="currentColor"/><rect x="7" y="0" width="4" height="13" fill="currentColor"/></svg>
                        </button>
                        <div class="pl-wave" id="w<?= $pid ?>">
                            <?php for ($w = 0; $w < 22; $w++): ?>
                            <b style="height:<?= rand(15,90) ?>%"></b>
                            <?php endfor; ?>
                        </div>
                        <span class="pl-time" id="t<?= $pid ?>">0:00</span>
                    </div>
                    <audio id="a<?= $pid ?>" preload="none">
                        <source src="audio/<?= $pid ?>.mp3" type="audio/mpeg">
                    </audio>
                    <!-- 進度提示（聽完 15 秒才解鎖）-->
                    <div class="pl-unlock-hint" id="hint<?= $pid ?>">[ 再聆聽片刻以解鎖 ]</div>
                </div>

                <div class="product-footer">
                    <span class="val" style="opacity:.3">cr / ???</span>
                    <a href="<?= $link_url ?>"
                       id="reveal-<?= $pid ?>"
                       class="enter-btn locked-btn"
                       onclick="return checkLock(<?= $pid ?>, this)">
                        [ 連結此頻率 ]
                    </a>
                </div>
            </div>

        <?php else: ?>
            <!-- visual style：正常顯示 -->
            <a href="<?= $link_url ?>" class="product-img-wrap placeholder-box">
                <img src="product_img/<?= htmlspecialchars($row['img_file'] ?? 'default.jpg') ?>"
                     class="bio-img-fill"
                     alt="<?= htmlspecialchars($row['p_name']) ?>"
                     onerror="this.src='product_img/default.jpg'">
                <div class="scanline-overlay"></div>
                <div class="frame-metadata">id_<?= str_pad($pid, 3, '0', STR_PAD_LEFT) ?></div>
            </a>

            <div class="product-meta">
                <h2 class="product-name"><?= htmlspecialchars($row['p_name']) ?></h2>
                <p class="product-intro"><?= htmlspecialchars(mb_substr($row['p_intro'], 0, 45, 'utf-8')) ?>...</p>
                <div class="product-footer">
                    <span class="val">cr / <?= number_format($row['p_price']) ?></span>
                    <a href="<?= $link_url ?>" class="enter-btn">[ 存取數據 ]</a>
                </div>
            </div>
        <?php endif; ?>

        </article>
    <?php endwhile; ?>
    </div>
    <?php else: ?>
        <div class="empty-state">[ 警告：分類查無數據 ]</div>
    <?php endif; ?>
    </main>

    <?php if ($totalPages_rs >= 1): ?>
    <div class="pagination-wrap">
        <?php for ($i = 0; $i <= $totalPages_rs; $i++): ?>
        <a href="?classid=<?= $classid ?>&nav=<?= urlencode($nav_from) ?>&pageNum_rs=<?= $i ?>"
           class="pager-link <?= ($i == $pageNum_rs) ? 'active' : '' ?>">
            0<?= $i + 1 ?>
        </a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>

    <div class="exit-wrapper">
        <div class="exit-btn" onclick="location.href='index_p01.php'">[ return to system ]</div>
    </div>

    <footer class="main-footer">
        <span class="footer-item">read more</span>
        <span class="footer-item">zen_seed@gmail.com</span>
        <span class="footer-item">subscribe</span>
    </footer>

</div>
</div>

<script>
(function () {
    var cur     = null;
    // 每個 id 累計已播秒數
    var listenSec = {};
    // sessionStorage 還原已解鎖
    var unlocked = new Set(JSON.parse(sessionStorage.getItem('zs_unlocked') || '[]'));
    var UNLOCK_SEC = 0;  // ← 調整解鎖門檻秒數

    // 頁面載入時還原已解鎖的按鈕
    unlocked.forEach(doUnlock);

    function doUnlock(id) {
        var btn  = document.getElementById('reveal-' + id);
        var hint = document.getElementById('hint' + id);
        if (btn)  { btn.classList.remove('locked-btn'); btn.removeAttribute('onclick'); }
        if (hint) { hint.textContent = '[ 頻率解鎖 — 選擇組件 ]'; hint.classList.add('unlocked'); }
    }

    function tryUnlock(id) {
        if (unlocked.has(id)) return;
        unlocked.add(id);
        sessionStorage.setItem('zs_unlocked', JSON.stringify([...unlocked]));
        doUnlock(id);
        // 閃爍提示解鎖
        var btn = document.getElementById('reveal-' + id);
        if (btn) { btn.classList.add('unlocked-pulse'); }
    }

    window.checkLock = function (id, el) {
        if (el.classList.contains('locked-btn')) {
            el.classList.add('lock-shake');
            setTimeout(function () { el.classList.remove('lock-shake'); }, 450);
            return false;
        }
        return true;
    };

    window.plPlay = function (btn, id) {
        var audio = document.getElementById('a' + id);
        var wave  = document.getElementById('w' + id);
        var ip    = btn.querySelector('.i-play');
        var ipa   = btn.querySelector('.i-pause');

        // 停掉其他播放
        if (cur && cur.id !== id) {
            cur.audio.pause();
            cur.btn.querySelector('.i-play').style.display  = '';
            cur.btn.querySelector('.i-pause').style.display = 'none';
            cur.wave.classList.remove('playing');
        }

        if (audio.paused) {
            audio.play().catch(function () {});
            ip.style.display  = 'none';
            ipa.style.display = '';
            wave.classList.add('playing');
            cur = { id: id, audio: audio, btn: btn, wave: wave };
            if (!listenSec[id]) listenSec[id] = 0;

            audio.ontimeupdate = function () {
                // 更新時間顯示
                var el = document.getElementById('t' + id);
                if (el) {
                    var m = Math.floor(audio.currentTime / 60);
                    var s = String(Math.floor(audio.currentTime % 60)).padStart(2, '0');
                    el.textContent = m + ':' + s;
                }
                // 累計聆聽秒數達標即解鎖
                listenSec[id] = audio.currentTime;
                if (listenSec[id] >= UNLOCK_SEC) tryUnlock(id);
            };

            audio.onended = function () {
                ip.style.display  = '';
                ipa.style.display = 'none';
                wave.classList.remove('playing');
                cur = null;
                tryUnlock(id); // 播完也解鎖
            };
        } else {
            audio.pause();
            ip.style.display  = '';
            ipa.style.display = 'none';
            wave.classList.remove('playing');
            cur = null;
        }
    };

    // 游標 fallback
    var p = document.getElementById('custom-pointer');
    if (p && !window.__cursorBound) {
        window.__cursorBound = true;
        window.addEventListener('mousemove', function (e) {
            p.style.transform = 'translate3d(' + e.clientX + 'px,' + e.clientY + 'px,0)';
        });
    }
// 如果門檻是 0，掃描頁面上所有鎖定的按鈕並直接解鎖
if (UNLOCK_SEC === 0) {
    document.querySelectorAll('.locked-btn').forEach(function(btn) {
        // 從 id "reveal-123" 中取得數字 123
        var id = btn.id.replace('reveal-', '');
        if (id) tryUnlock(parseInt(id));
    });
}
}());
</script>

<?php ; require_once("js.php"); ?>
</body>
</html>