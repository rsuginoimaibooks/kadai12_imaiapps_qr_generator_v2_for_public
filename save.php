<?php
session_start();
require_once("funcs.php");
sschk(); // ログインチェック

header('Content-Type: application/json; charset=UTF-8');

// --- 1) POST & CSRF ---
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}
$csrf = $_POST['csrf'] ?? '';
if (!check_csrf_token($csrf)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'CSRF token invalid']);
    exit;
}

// --- 2) 入力取得 & バリデーション（スタッフは廃止） ---
$store = trim($_POST["store"] ?? '');
$isbn  = trim($_POST["isbn"]  ?? '');
$memo  = trim($_POST["memo"]  ?? '');

if ($store === '' || $isbn === '') {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => '店舗名・ISBNは必須です']);
    exit;
}

// ISBN 正規化（ハイフン除去）
$isbn_digits = preg_replace('/[^0-9]/', '', $isbn);

// ISBN は 13 桁のみ許容（必要に応じて10→13変換を追加）
if (!preg_match('/^\d{13}$/', $isbn_digits)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'ISBNは13桁の数字で入力してください（ハイフン可）']);
    exit;
}

// --- 3) アプリの商品ページURL（DB側で GENERATED だが、レスポンス用に同式で生成） ---
$url = "https://app.bsap.jp/bookstore/page?corp=1&type=product&id=" . urlencode($isbn_digits);

// --- 4) DB登録（staff, url は挿入しない） ---
try {
    $pdo = db_conn();

    $sql = "INSERT INTO qrlist_table (owner_id, store, isbn, memo, created_at)
            VALUES (:owner_id, :store, :isbn, :memo, NOW())";

    $stmt = $pdo->prepare($sql);
    $ownerId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

    // owner_id は NULL 可（外部キーは ON DELETE SET NULL）
    $stmt->bindValue(':owner_id', $ownerId, $ownerId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(':store',    $store,       PDO::PARAM_STR);
    $stmt->bindValue(':isbn',     $isbn_digits, PDO::PARAM_STR);
    $stmt->bindValue(':memo',     $memo,        PDO::PARAM_STR);

    $stmt->execute();
    $new_id = (int)$pdo->lastInsertId();
} catch (Throwable $e) {
    error_log('save.php insert error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => '保存に失敗しました']);
    exit;
}

// --- 5) QR画像URL（外部API） ---
$qr_size = '300x300';
$qr_api  = 'https://api.qrserver.com/v1/create-qr-code/';
$qr_image_url = $qr_api . '?format=png&size=' . rawurlencode($qr_size) . '&data=' . rawurlencode($url);

// --- 6) 成功レスポンス ---
echo json_encode([
    'ok'          => true,
    'id'          => $new_id,
    'url'         => $url,            // 表示/確認用
    'qr_image'    => $qr_image_url,   // <img> src 用
    'downloadUrl' => $qr_image_url,   // <a download> 用
]);
