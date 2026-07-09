<?php
/**
 * captcha.php — 生物辨識驗證碼產生器 (SVG 免疫版)
 * 解決伺服器未開 GD 庫導致的破圖問題
 */
(!isset($_SESSION)) ? session_start() : '';

$width  = 180;
$height = 56;
$length = 5;

$chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$code  = '';
for ($i = 0; $i < $length; $i++) {
    $code .= $chars[random_int(0, strlen($chars) - 1)];
}
$_SESSION['captcha_code'] = $code;

// 強制宣告為 SVG 格式
header('Content-Type: image/svg+xml');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

// ── 開始輸出 SVG ──
echo '<?xml version="1.0" encoding="utf-8"?>';
?>
<svg xmlns="http://www.w3.org/2000/svg" width="<?php echo $width; ?>" height="<?php echo $height; ?>" viewBox="0 0 <?php echo $width; ?> <?php echo $height; ?>" style="background: #000000;">
    
    <rect x="0" y="0" width="<?php echo $width-1; ?>" height="<?php echo $height-1; ?>" fill="none" stroke="rgba(100, 0, 0, 0.5)" stroke-width="1" />

    <g stroke="rgba(30, 0, 0, 0.7)" stroke-width="1">
        <?php for ($y = 0; $y < $height; $y += 4): ?>
            <line x1="0" y1="<?php echo $y; ?>" x2="<?php echo $width; ?>" y2="<?php echo $y; ?>" />
        <?php endfor; ?>
    </g>

    <g stroke="rgba(100, 0, 0, 0.3)" stroke-width="1">
        <?php for ($i = 0; $i < 4; $i++): ?>
            <line x1="<?php echo random_int(0, $width/2); ?>" y1="<?php echo random_int(0, $height); ?>" 
                  x2="<?php echo random_int($width/2, $width); ?>" y2="<?php echo random_int(0, $height); ?>" />
        <?php endfor; ?>
    </g>

    <g font-family="monospace" font-weight="bold" font-size="22" letter-spacing="4">
        <?php 
        $startX = ($width - (22 * $length)) / 2 + 10;
        for ($i = 0; $i < $length; $i++): 
            $cx = $startX + ($i * 24) + random_int(-2, 2);
            $cy = 34 + random_int(-3, 3);
            $color = random_int(0, 1) ? '#c8f0f5' : '#dc0000'; // 冷藍或駭客紅
        ?>
            <text x="<?php echo $cx; ?>" y="<?php echo $cy; ?>" fill="<?php echo $color; ?>"><?php echo $code[$i]; ?></text>
        <?php endfor; ?>
    </g>
</svg>