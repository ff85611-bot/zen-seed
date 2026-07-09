<?php
if (session_status() === PHP_SESSION_NONE) session_start();

$current_file = basename($_SERVER['PHP_SELF']);
$is_logged_in = !empty($_SESSION['member_id']);
$member_name  = htmlspecialchars(
    mb_substr((string)($_SESSION['member_name'] ?? ''), 0, 10, 'UTF-8'),
    ENT_QUOTES,
    'UTF-8'
);

// ── 處理登出 ─────────────────────────────────────
if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $p['path'],
            $p['domain'],
            $p['secure'],
            $p['httponly']
        );
    }
    session_destroy();
    header('Location: index_p01.php');
    exit;
}
?>
<nav class="main-nav ui-base navbar navbar-expand">
    <ul class="navbar-nav">

        <?php if ($current_file === 'index_p01.php'): ?>
            <li class="nav-item">
                <a class="nav-link p-0" href="#about-section">
                    about <span class="sub-text">( 系統起源 )</span>
                </a>
            </li>
        <?php endif; ?>

        <?php multiList01(); ?>
        <?php multiList02(); ?>

        <li class="nav-item">
            <a class="nav-link p-0" href="cart_list.php">
                cart <span class="sub-text">( 神經貯藏 )</span>
            </a>
        </li>

        <!-- ── 會員區塊 ── -->
        <?php if ($is_logged_in): ?>
            <!-- 已登入：顯示名稱 + 登出 -->
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle p-0" href="#" role="button"
                    data-bs-toggle="dropdown" data-bs-auto-close="outside">
                    <span class="member-dot" aria-hidden="true"></span>
                    <?= $member_name ?>
                    <span class="sub-text">( 神經節點 )</span>
                </a>
                <ul class="dropdown-menu member-menu">
                    <li>
                        <span class="dropdown-item member-id-label">
                            // id_<?= str_pad((int)$_SESSION['member_id'], 5, '0', STR_PAD_LEFT) ?>
                        </span>
                    </li>
                    <li>
                        <a class="dropdown-item" href="checkout.php">
                            [ 結帳程序 // checkout ]
                        </a>
                    </li>
                    <li>
                        <hr class="dropdown-divider member-divider">
                    </li>
                    <li>
                        <a class="dropdown-item member-logout"
                            href="navbar.php?logout=1"
                            onclick="return confirm('確認登出神經網路？')">
                            [ 中斷連線 // logout ]
                        </a>
                    </li>
                </ul>
            </li>

        <?php else: ?>
            <!-- 未登入：顯示 login 入口 -->
            <li class="nav-item">
                <a class="nav-link p-0"
                    href="login.php?redirect=<?= urlencode($current_file) ?>">
                    login <span class="sub-text">( 身分辨識 )</span>
                </a>
            </li>
        <?php endif; ?>

    </ul>
</nav>

<style>
    /* ── 會員在線指示燈 ── */
    .member-dot {
        display: inline-block;
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #39ff14;
        box-shadow: 0 0 7px #39ff14;
        margin-right: 7px;
        vertical-align: middle;
        animation: memberBlink 2.5s infinite ease-in-out;
    }

    @keyframes memberBlink {

        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: 0.35;
        }
    }

    /* 會員 dropdown 微調 */
    .member-menu {
        min-width: 200px;
    }

    .member-id-label {
        font-size: 9px !important;
        letter-spacing: 4px !important;
        color: var(--red) !important;
        opacity: 0.35 !important;
        padding: 10px 25px 6px !important;
        cursor: default !important;
        pointer-events: none;
    }

    .member-divider {
        border-color: rgba(255, 0, 0, 0.15) !important;
        margin: 4px 0 !important;
    }

    .member-logout {
        color: rgba(255, 60, 60, 0.7) !important;
        transition: color .2s, background .2s !important;
    }

    .member-logout:hover {
        color: #fff !important;
        background: rgba(255, 0, 0, 0.25) !important;
    }
</style>

<?php
/* ── digital music 下拉 ── */
function multiList01()
{
    global $link;
?>
    <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle p-0" href="#" role="button"
            data-bs-toggle="dropdown" data-bs-auto-close="outside">
            digital music <span class="sub-text">( 神經音景 )</span>
        </a>
        <ul class="dropdown-menu">
            <?php
            $sql_l1    = "SELECT * FROM pyclass WHERE level=1 ORDER BY sort";
            $pyclass_l1 = $link->query($sql_l1);
            while ($r1 = $pyclass_l1->fetch()):
                $sql_check = sprintf(
                    "SELECT COUNT(*) as cnt FROM pyclass WHERE level=2 AND uplink=%d",
                    (int)$r1['classid']
                );
                $chk = $link->query($sql_check)->fetch();
                if ($chk['cnt'] > 0):
            ?>
                    <li class="nav-item dropend">
                        <a class="dropdown-item dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            [ <?= htmlspecialchars($r1['cname']) ?> ] »
                        </a>
                        <?php
                        $sql2     = sprintf(
                            "SELECT * FROM pyclass WHERE level=2 AND uplink=%d ORDER BY sort",
                            (int)$r1['classid']
                        );
                        $pyclass02 = $link->query($sql2);
                        ?>
                        <ul class="dropdown-menu">
                            <?php while ($r2 = $pyclass02->fetch()): ?>
                                <li>
                                    <a class="dropdown-item"
                                        href="page_list.php?classid=<?= (int)$r2['classid'] ?>&nav=digital">
                                        [ <?= htmlspecialchars($r2['cname']) ?> ]
                                    </a>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    </li>
                <?php else: ?>
                    <li>
                        <a class="dropdown-item"
                            href="page_list.php?classid=<?= (int)$r1['classid'] ?>&nav=digital&level=1">
                            [ <?= htmlspecialchars($r1['cname']) ?> ]
                        </a>
                    </li>
            <?php endif;
            endwhile; ?>
        </ul>
    </li>
<?php
}

/* ── visual style 下拉 ── */
function multiList02()
{
    global $link;
?>
    <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle p-0" href="#" role="button"
            data-bs-toggle="dropdown" data-bs-auto-close="outside">
            visual style <span class="sub-text">( 生化檔案庫 )</span>
        </a>
        <ul class="dropdown-menu">
            <?php
            $sql_l1    = "SELECT * FROM pyclass WHERE level=1 ORDER BY sort";
            $pyclass_l1 = $link->query($sql_l1);
            while ($r1 = $pyclass_l1->fetch()):
                $sql_check = sprintf(
                    "SELECT COUNT(*) as cnt FROM pyclass WHERE level=2 AND uplink=%d",
                    (int)$r1['classid']
                );
                $chk = $link->query($sql_check)->fetch();
                if ($chk['cnt'] > 0):
            ?>
                    <li class="nav-item dropend">
                        <a class="dropdown-item dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            [ <?= htmlspecialchars($r1['cname']) ?> ] »
                        </a>
                        <?php
                        $sql2     = sprintf(
                            "SELECT * FROM pyclass WHERE level=2 AND uplink=%d ORDER BY sort",
                            (int)$r1['classid']
                        );
                        $pyclass02 = $link->query($sql2);
                        ?>
                        <ul class="dropdown-menu">
                            <?php while ($r2 = $pyclass02->fetch()): ?>
                                <li>
                                    <a class="dropdown-item"
                                        href="page_list.php?classid=<?= (int)$r2['classid'] ?>&nav=visual">
                                        [ <?= htmlspecialchars($r2['cname']) ?> ]
                                    </a>
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    </li>
                <?php else: ?>
                    <li>
                        <a class="dropdown-item"
                            href="page_list.php?classid=<?= (int)$r1['classid'] ?>&nav=visual&level=1">
                            [ <?= htmlspecialchars($r1['cname']) ?> ]
                        </a>
                    </li>
            <?php endif;
            endwhile; ?>
        </ul>
    </li>
<?php
}
?>