<?php

/**
 * login.php — 神經網路身分辨識 // MEMBER AUTH
 * 登入成功後跳轉 $_GET['redirect'] 或 index_p01.php
 */
(!isset($_SESSION)) ? session_start() : '';
require_once('Connections/conn_db.php');

// 已登入者直接跳轉
if (!empty($_SESSION['member_id'])) {
    $go = isset($_GET['redirect']) ? $_GET['redirect'] : 'index_p01.php';
    header('Location: ' . $go);
    exit;
}

$error   = '';
$redirect = isset($_GET['redirect']) ? htmlspecialchars($_GET['redirect'], ENT_QUOTES, 'UTF-8') : 'index_p01.php';

// ── POST 處理 ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account  = trim((string)($_POST['account']  ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));

    if ($account === '' || $password === '') {
        $error = '[ 錯誤：請填寫帳號與密碼 ]';
    } else {
        $stmt = $link->prepare(
            'SELECT m_id, m_account, m_password, m_name FROM member WHERE m_account = ? LIMIT 1'
        );
        $stmt->execute([$account]);
        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($member && password_verify($password, $member['m_password'])) {
            // ★ Bug 2 修正：先備份 Session 資料（含購物車）
            //   session_regenerate_id(true) 會刪除舊 session 檔，
            //   部分伺服器環境下資料尚未 flush 就被刪除，導致 $_SESSION['cart'] 消失。
            $session_backup = $_SESSION;

            session_regenerate_id(true); // 防 Session Fixation，產生新 session ID

            // 還原備份的資料（新 session 已繼承舊資料，但保險起見合併一次）
            foreach ($session_backup as $k => $v) {
                if (!isset($_SESSION[$k])) $_SESSION[$k] = $v;
            }

            $_SESSION['member_id']   = $member['m_id'];
            $_SESSION['member_name'] = $member['m_name'] ?: $member['m_account'];
            $go = isset($_POST['redirect']) ? $_POST['redirect'] : $redirect;
            header('Location: ' . $go);
            exit;
        } else {
            $error = '[ 身分驗證失敗：帳號或密碼錯誤 ]';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-Hant">

<head>
    <?php require_once('headfile.php'); ?>
    <link rel="stylesheet" href="assets/css/page_list.css">
    <link rel="stylesheet" href="auth.css">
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
        <div class="auth-shell">
            <div class="auth-panel">
                <div class="auth-inner">
                    <h1 class="auth-title" style="text-align: center; line-height: 1.4;">
                        identity scan // 身分辨識
                    </h1>

                    <?php if ($error): ?>
                        <div class="auth-error"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="post" action="login.php" autocomplete="off">
                        <input type="hidden" name="redirect" value="<?= $redirect ?>">

                        <div class="auth-field">
                            <label class="auth-label" for="account">// account_id</label>
                            <input class="auth-input" type="text" id="account" name="account"
                                placeholder="enter account" autocomplete="username"
                                value="<?= isset($_POST['account']) ? htmlspecialchars($_POST['account'], ENT_QUOTES, 'UTF-8') : '' ?>">
                        </div>

                        <div class="auth-field">
                            <label class="auth-label" for="password">// cipher_key</label>
                            <input class="auth-input" type="password" id="password" name="password"
                                placeholder="••••••••" autocomplete="current-password">
                        </div>

                        <button class="auth-submit" type="submit">[ initiate auth // 啟動驗證 ]</button>
                    </form>

                    <div class="auth-links">
                        <a href="index_p01.php">← 返回主神經幹</a>
                        <a href="register.php">新增神經節點 // register</a>
                    </div>
                    <div class="auth-id-bar">SYS_AUTH_MODULE_v2.1 // SESSION_SECURED</div>
                </div>
            </div>
        </div>
    </div>

    <?php $js_bundle = 'lite';
    require_once('js.php'); ?>
</body>

</html>