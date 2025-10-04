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

// 3) ID検証（数値のみ許容）
$id = $_POST['id'] ?? '';
if (!ctype_digit((string)$id)) {
    http_response_code(422);
    exit('ParamError: id');
}
$id = (int)$id;

// 4) 削除（必要に応じて所有者制約を追加）
try {
    $pdo = db_conn();

    // 所有者制約を入れる場合は以下を使用:
    // $uid = (int)($_SESSION['user_id'] ?? 0);
    // $sql = "DELETE FROM qrlist_table WHERE id = :id AND owner_id = :uid";

    $sql = "DELETE FROM qrlist_table WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    // 所有者制約を入れるなら:
    // $stmt->bindValue(':uid', $uid, PDO::PARAM_INT);

    $stmt->execute();

    // 影響行が0なら対象なし（存在しない/権限なし）。挙動は要件に合わせて調整可能。
    // if ($stmt->rowCount() === 0) {
    //     http_response_code(404);
    //     exit('RecordNotFound');
    // }

    // 5) 完了後リダイレクト
    redirect('view.php');

} catch (Throwable $e) {
    error_log('delete.php error: ' . $e->getMessage());
    http_response_code(500);
    exit('削除に失敗しました');
}
