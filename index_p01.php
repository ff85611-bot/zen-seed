<?php (!isset($_SESSION)) ? session_start() : ""; ?>
<!-- 如果session沒有啟動就啟動session，這是跨網頁變數存取 -->
<?php require_once('Connections/conn_db.php'); ?>
<!-- 這是將資料庫 連線程式載入 -->
<!-- 載入共用php函數庫 -->
<?php require_once('php_lib.php'); ?>
<!DOCTYPE html>
<html>

<head>
    <!-- 引入headfile -->
    <?php require_once("headfile.php"); ?>

</head>

<body>
    <canvas id="hydra-canvas"></canvas>

    <div id="custom-pointer">
        <svg width="28" height="28" viewBox="0 0 24 24">
            <path d="M2 2L22 10L12 12L10 22L2 2Z" fill="#ff0000" stroke="#000" stroke-width="0.5" />
        </svg>
    </div>

    <div id="overlay-ui"></div>

    <div id="page-landing">
        <div id="enter-trigger" class="main-enter ui-base">ENTER</div>
    </div>

    <div id="page-about" class="ui-base">
        <!-- 引入about區 -->
        <?php require_once("about.php"); ?>
    </div>

    <div id="page-main">
        <div class="site-logo" id="site-logo-btn">zen seed</div>
        <!-- 引入navbar區 -->
        <?php require_once("navbar.php"); ?>

        <section class="hero-section">
            <!-- 引入hero區 -->
            <?php require_once("hero.php"); ?>
        </section>

        <div class="content-container">

            <div class="section-module col-12">
                <!-- 引入visual concept區 -->
                <?php require_once("visual.php"); ?>
            </div>

            <div class="section-module col-7">
                <!-- 引入sound reference區 -->
                <?php require_once("sound.php"); ?>
            </div>

            <div class="section-module col-5 col-offset-top">
                <!-- 引入archive區 -->
                <?php require_once("archive.php"); ?>
            </div>

            <div class="col-12 soul-quote">
                <p>"sound is how i build identity"</p>
            </div>

            <div class="col-12 pricing-section ui-base">
                <!-- 引入pricing區 -->
                <?php require_once("price.php"); ?>
            </div>

            <div class="exit-wrapper col-12">
                <div class="exit-btn ui-base" onclick="goBack()">[ Exit System ]</div>
            </div>

            <footer class="main-footer ui-base col-12">
                <span class="footer-item">read more</span>
                <span class="footer-item">zen_seed@gmail.com</span>
                <span class="footer-item">subscribe</span>
            </footer>

        </div>
    </div>
    <!-- 引入js區 -->
    <?php require_once('js.php'); ?>
</body>

</html>