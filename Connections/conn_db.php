<?php
// PDO SQL連線指令
$dsn = "mysql:host=btbayvkbpiatuu5lbd8d-mysql.services.clever-cloud.com;dbname=btbayvkbpiatuu5lbd8d;charset=utf8";
$user = "utelnnseo55xwaey";
$password = "NFjje4YCEzVCrcyDkmrh";

try {
    // 建立 PDO 連線物件，並在第四個參數中注入核心設定
    $link = new PDO($dsn, $user, $password, [
        // 🎯 關鍵修正 1：強制讓 PDO 遇到錯誤時直接噴出 Exception，這樣我們才能抓到真正的病灶
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

        // 🎯 關鍵修正 2：關閉模擬預處理，改用 MySQL 原生預處理。這能徹底解決 utf8 欄位解譯錯誤的問題
        PDO::ATTR_EMULATE_PREPARES => false,

        // 預設抓取資料的格式為關聯陣列（方便對應 $member['m_id']）
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    // 如果連線帳密或伺服器崩潰，直接在這裡攔截並顯示
    die("[ 主神經網絡中斷 ] 核心連線失敗: " . $e->getMessage());
}

// 設定預設時區為台北
date_default_timezone_set("Asia/Taipei");
