<?php

/*
register.php — 神經節點植入 // NEW MEMBER REGISTRATION
 */
(!isset($_SESSION)) ? session_start() : '';
require_once('Connections/conn_db.php');

// 已登入直接跳轉
if (!empty($_SESSION['member_id'])) {
    header('Location: index_p01.php');
    exit;
}

$errors  = [];
$success = false;
$vals    = ['account' => '', 'name' => '', 'email' => '', 'phone' => ''];

// ── POST 處理 ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account  = trim((string)($_POST['account']  ?? ''));
    $name     = trim((string)($_POST['name']     ?? ''));
    $email    = trim((string)($_POST['email']    ?? ''));
    $phone    = trim((string)($_POST['phone']    ?? ''));
    $pw1      = (string)($_POST['password']  ?? '');
    $pw2      = (string)($_POST['password2'] ?? '');
    $captcha  = strtoupper(trim((string)($_POST['captcha'] ?? '')));

    $vals = compact('account', 'name', 'email', 'phone');

    // 驗證碼比對
    $expected = strtoupper(trim((string)($_SESSION['captcha_code'] ?? '')));
    if ($captcha === '' || $captcha !== $expected) {
        $errors[] = '[ 神經掃描失敗：驗證碼錯誤，請重新確認 ]';
    }
    // 刷新驗證碼（無論對錯都換掉）
    unset($_SESSION['captcha_code']);

    // 欄位驗證
    if ($account === '') {
        $errors[] = '[ 帳號不得為空 ]';
    } elseif (mb_strlen($account) < 4 || mb_strlen($account) > 30) {
        $errors[] = '[ 帳號須介於 4–30 字元 ]';
    }

    if ($pw1 === '') {
        $errors[] = '[ 密碼不得為空 ]';
    } elseif (strlen($pw1) < 8) {
        $errors[] = '[ 密碼最少 8 個字元 ]';
    } elseif ($pw1 !== $pw2) {
        $errors[] = '[ 兩次密碼輸入不一致 ]';
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '[ 電子信箱格式不正確 ]';
    }

    // 帳號唯一性
    if (empty($errors)) {
        $chk = $link->prepare('SELECT m_id FROM member WHERE m_account = ? LIMIT 1');
        $chk->execute([$account]);
        if ($chk->fetch()) {
            $errors[] = '[ 帳號已存在，請換一個 ]';
        }
    }

    // 寫入
    if (empty($errors)) {
        $hash = password_hash($pw1, PASSWORD_BCRYPT);
        $ins  = $link->prepare(
            'INSERT INTO member (m_account, m_password, m_name, m_email, m_phone, m_created)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        $ins->execute([$account, $hash, $name, $email, $phone]);
        $success = true;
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
                        node implant // 植入節點
                    </h1>

                    <?php if ($success): ?>
                        <div class="auth-success">
                            ✓ 神經節點植入成功。<br>
                            身分碼已核准，可前往
                            <a href="login.php" style="color:#39ff14;text-decoration:underline;">登入系統</a>
                            啟動會員存取。
                        </div>
                    <?php else: ?>

                        <?php if (!empty($errors)): ?>
                            <div class="auth-errors">
                                <?php foreach ($errors as $e): ?>
                                    <div class="auth-error-item"><?= htmlspecialchars($e) ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <form method="post" action="register.php" autocomplete="off">

                            <!-- 必填區：帳號與密碼 -->

                            <div class="auth-field">
                                <label class="auth-label" for="account">
                                    account_id <span class="req">*</span>
                                </label>
                                <input class="auth-input" type="text" id="account" name="account"
                                    placeholder="4–30 chars" maxlength="30" autocomplete="off"
                                    value="<?= htmlspecialchars($vals['account'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <div class="auth-row">
                                <div class="auth-field">
                                    <label class="auth-label" for="password">
                                        cipher_key <span class="req">*</span>
                                    </label>
                                    <input class="auth-input" type="password" id="password" name="password"
                                        placeholder="min 8 chars" autocomplete="new-password">
                                </div>
                                <div class="auth-field">
                                    <label class="auth-label" for="password2">
                                        confirm_key <span class="req">*</span>
                                    </label>
                                    <input class="auth-input" type="password" id="password2" name="password2"
                                        placeholder="re-enter" autocomplete="new-password">
                                </div>
                            </div>

                            <hr class="auth-divider">

                            <!-- 選填區：個人資訊 -->

                            <div class="auth-row">
                                <div class="auth-field">
                                    <label class="auth-label" for="name">display_name</label>
                                    <input class="auth-input" type="text" id="name" name="name"
                                        placeholder="your name" maxlength="50"
                                        value="<?= htmlspecialchars($vals['name'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="auth-field">
                                    <label class="auth-label" for="phone">comm_freq // phone</label>
                                    <input class="auth-input" type="tel" id="phone" name="phone"
                                        placeholder="09xx-xxxxxx" maxlength="20"
                                        value="<?= htmlspecialchars($vals['phone'], ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                            </div>

                            <div class="auth-field">
                                <label class="auth-label" for="email">signal_route // email</label>
                                <input class="auth-input" type="email" id="email" name="email"
                                    placeholder="neuron@domain.com" maxlength="100"
                                    value="<?= htmlspecialchars($vals['email'], ENT_QUOTES, 'UTF-8') ?>">
                            </div>

                            <hr class="auth-divider">

                            <!-- 驗證碼 -->

                            <div class="auth-field">
                                <label class="auth-label">
                                    neural_scan_code <span class="req">*</span>
                                </label>
                                <div class="captcha-wrap">
                                    <!-- GD 驗證碼圖片 -->
                                    <div class="captcha-col">
                                        <img src="captcha.php" alt="captcha" class="captcha-img"
                                            id="captchaImg" width="180" height="56">
                                        <button type="button" class="captcha-refresh" id="refreshCaptcha">
                                            [ ↻ re-scan // 重新掃描 ]
                                        </button>
                                    </div>
                                    <!-- 輸入欄 -->
                                    <div class="captcha-field">
                                        <input class="auth-input" type="text" id="captcha" name="captcha"
                                            placeholder="enter code" maxlength="6"
                                            autocomplete="off"
                                            style="text-transform:uppercase;letter-spacing:6px;">
                                        <div class="captcha-hint">// case insensitive — 不區分大小寫</div>
                                    </div>
                                </div>
                            </div>

                            <button class="auth-submit" type="submit">[ inject node // 確認植入 ]</button>
                        </form>

                    <?php endif; ?>

                    <div class="auth-links">
                        <a href="index_p01.php">← 返回主神經幹</a>
                        <a href="login.php">已有節點？登入系統</a>
                    </div>
                    <div class="auth-id-bar">NODE_IMPLANT_MODULE_v2.1 // ENCRYPTED_STORAGE</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // 刷新驗證碼（不重整頁面）
        document.getElementById('refreshCaptcha').addEventListener('click', function() {
            var img = document.getElementById('captchaImg');
            img.src = 'captcha.php?t=' + Date.now();
            document.getElementById('captcha').value = '';
        });
    </script>
    <?php $js_bundle = 'lite';
    require_once('js.php'); ?>
</body>

</html>