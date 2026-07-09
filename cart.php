<?php

/**
 * 購物車 API：add（預設）／update 數量／remove 列
 * DB 連線：Connections/conn_db.php 之 $link（PDO）
 */
(!isset($_SESSION)) ? session_start() : "";
require_once('Connections/conn_db.php');

$action = isset($_POST['action']) ? trim((string) $_POST['action']) : 'add';
$is_ajax = isset($_POST['ajax']);
$back = isset($_POST['back']) ? (string) $_POST['back'] : 'cart_list.php';
$p_id = isset($_POST['p_id']) ? (int) $_POST['p_id'] : 0;

function cart_ensure(): void
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
}

/** 幾種商品、總件數、總金額（依 Session 重算） */
function cart_session_stats(): array
{
    cart_ensure();
    $lines = count($_SESSION['cart']);
    $qtySum = 0;
    $subtotal = 0.0;
    foreach ($_SESSION['cart'] as $row) {
        $q = isset($row['qty']) ? (int) $row['qty'] : 0;
        $qtySum += $q;
        $subtotal += (float) ($row['p_price'] ?? 0) * $q;
    }
    return [
        'cart_line_count' => $lines,
        'cart_total_qty' => $qtySum,
        'cart_subtotal' => $subtotal,
    ];
}

function cart_find_index(int $p_id): ?int
{
    cart_ensure();
    foreach ($_SESSION['cart'] as $i => $item) {
        if ((int) ($item['p_id'] ?? 0) === $p_id) {
            return (int) $i;
        }
    }
    return null;
}

function send_response(string $status, string $msg, string $back, bool $is_ajax, array $extra = []): void
{
    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        $payload = array_merge(['status' => $status, 'message' => $msg], cart_session_stats(), $extra);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
    header('Location: ' . $back);
    exit;
}

function member_id(): int
{
    return !empty($_SESSION['member_id']) ? (int) $_SESSION['member_id'] : 0;
}

/** 會員購物車：新增或累加數量
 *  ★ 包覆 try-catch：DB 錯誤只記 log，不中斷 Session 購物車的正常回應
 */
function db_cart_add_or_increment(PDO $link, int $mid, int $p_id, int $qty): void
{
    if ($mid <= 0 || $qty <= 0) return;
    try {
        $chk = $link->prepare('SELECT id FROM cart WHERE member_id = ? AND p_id = ?');
        $chk->execute([$mid, $p_id]);
        $existing = $chk->fetch();
        if ($existing) {
            $link->prepare('UPDATE cart SET qty = qty + ? WHERE id = ?')
                 ->execute([$qty, $existing['id']]);
        } else {
            $link->prepare('INSERT INTO cart (member_id, p_id, qty) VALUES (?, ?, ?)')
                 ->execute([$mid, $p_id, $qty]);
        }
    } catch (\Throwable $e) {
        // DB 同步失敗只記 log；Session 購物車仍正常運作
        error_log('[cart] db_cart_add_or_increment error: ' . $e->getMessage());
    }
}

function db_cart_set_qty(PDO $link, int $mid, int $p_id, int $qty): void
{
    if ($mid <= 0) return;
    try {
        if ($qty <= 0) {
            $link->prepare('DELETE FROM cart WHERE member_id = ? AND p_id = ?')
                 ->execute([$mid, $p_id]);
            return;
        }
        $link->prepare('UPDATE cart SET qty = ? WHERE member_id = ? AND p_id = ?')
             ->execute([$qty, $mid, $p_id]);
    } catch (\Throwable $e) {
        error_log('[cart] db_cart_set_qty error: ' . $e->getMessage());
    }
}

function db_cart_remove(PDO $link, int $mid, int $p_id): void
{
    if ($mid <= 0) return;
    try {
        $link->prepare('DELETE FROM cart WHERE member_id = ? AND p_id = ?')
             ->execute([$mid, $p_id]);
    } catch (\Throwable $e) {
        error_log('[cart] db_cart_remove error: ' . $e->getMessage());
    }
}

cart_ensure();
$mid = member_id();

switch ($action) {

    case 'update':
    case 'set_qty':
        if ($p_id <= 0) {
            send_response('error', 'INVALID_ID', $back, $is_ajax);
        }
        $newQty = isset($_POST['qty']) ? (int) $_POST['qty'] : 1;
        $newQty = max(1, $newQty);
        $idx = cart_find_index($p_id);
        if ($idx === null) {
            send_response('error', 'LINE_NOT_FOUND', $back, $is_ajax);
        }
        $_SESSION['cart'][$idx]['qty'] = $newQty;
        db_cart_set_qty($link, $mid, $p_id, $newQty);
        $row = $_SESSION['cart'][$idx];
        $lineSub = (float) ($row['p_price'] ?? 0) * $newQty;
        send_response('success', 'UPDATED', $back, $is_ajax, [
            'handler' => 'update',
            'p_id' => $p_id,
            'qty' => $newQty,
            'line_subtotal' => $lineSub,
        ]);
        break;

    case 'remove':
        if ($p_id <= 0) {
            send_response('error', 'INVALID_ID', $back, $is_ajax);
        }
        $idx = cart_find_index($p_id);
        if ($idx === null) {
            send_response('error', 'LINE_NOT_FOUND', $back, $is_ajax);
        }
        array_splice($_SESSION['cart'], $idx, 1);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        db_cart_remove($link, $mid, $p_id);
        send_response('success', 'REMOVED', $back, $is_ajax, [
            'handler' => 'remove',
            'p_id' => $p_id,
        ]);
        break;

    case 'add':
        $qty = isset($_POST['qty']) ? max(1, (int) $_POST['qty']) : 1;
        $back = isset($_POST['back']) ? (string) $_POST['back'] : 'index_p01.php';
        if ($p_id <= 0) {
            send_response('error', 'INVALID_ID', $back, $is_ajax);
        }

        $stmt = $link->prepare('SELECT p_id, p_name, p_price FROM product WHERE p_id = ? AND p_open = 1 LIMIT 1');
        $stmt->execute([$p_id]);
        $product = $stmt->fetch();
        if (!$product) {
            send_response('error', 'PRODUCT_NOT_FOUND', $back, $is_ajax);
        }

        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ((int) $item['p_id'] === $p_id) {
                $item['qty'] += $qty;
                $found = true;
                break;
            }
        }
        unset($item);
        if (!$found) {
            $_SESSION['cart'][] = [
                'p_id' => $p_id,
                'p_name' => $product['p_name'],
                'p_price' => $product['p_price'],
                'qty' => $qty,
            ];
        }

        db_cart_add_or_increment($link, $mid, $p_id, $qty);
        $_SESSION['cart_added'] = $p_id;
        send_response('success', 'SPECIMEN_LOGGED', $back, $is_ajax, ['handler' => 'add']);
        break;

    default:
        send_response('error', 'INVALID_ACTION', $back, $is_ajax);
}