<?php
session_start();
require_once("funcs.php");
sschk(); // 認証

// 1) POSTのみ許可
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// 2) CSRF（フィールド名は 'csrf' で統一）
$token = $_POST['csrf'] ?? '';
if (!check_csrf_token($token)) {
    http_response_code(403);
    exit('Invalid CSRF Token');
}

// 3) 入力取得 & 検証（staffは廃止）
$id    = $_POST['id']    ?? '';
$store = trim($_POST['store'] ?? '');
$isbn  = trim($_POST['isbn']  ?? ''); // ハイフンは下で除去
$memo  = trim($_POST['memo']  ?? '');

if (!ctype_digit((string)$id)) {
    http_response_code(422);
    exit('ParamError: id');
}
$id = (int)$id;

if ($store === '' || $isbn === '') {
    http_response_code(422);
    exit('ParamError: required fields');
}

// ISBN正規化（非数字除去 → 13桁数字のみ許容）
$isbn_digits = preg_replace('/[^0-9]/', '', $isbn);
if (!preg_match('/^\d{13}$/', $isbn_digits)) {
    http_response_code(422);
    exit('Invalid ISBN Format');
}

// 4) 更新実行（urlはDBのGENERATED列に任せる）
//    所有者制約を入れる場合は WHERE に owner_id=:uid を追加してください。
try {
    $pdo = db_conn();

    // $uid = (int)($_SESSION['user_id'] ?? 0);  // 所有者制約を使う場合に利用

    $sql = "UPDATE qrlist_table
            SET store = :store,
                isbn  = :isbn,
                memo  = :memo,
                updated_at = NOW()
            WHERE id = :id";
            // 所有者制約を入れるなら:
            // WHERE id = :id AND owner_id = :uid

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':store', $store, PDO::PARAM_STR);
    $stmt->bindValue(':isbn',  $isbn_digits, PDO::PARAM_STR);
    $stmt->bindValue(':memo',  $memo, PDO::PARAM_STR);
    $stmt->bindValue(':id',    $id, PDO::PARAM_INT);
    // 所有者制約を入れるなら:
    // $stmt->bindValue(':uid', $uid, PDO::PARAM_INT);

    $stmt->execute();

    // 影響行ゼロは「対象無し/権限無し」の可能性（必要ならログに出す）
    // if ($stmt->rowCount() === 0) { error_log("update: no rows affected for id={$id}"); }

    redirect('view.php');
} catch (Throwable $e) {
    error_log('update.php error: ' . $e->getMessage());
    http_response_code(500);
    exit('更新に失敗しました');
}
