<?php
session_start();
require_once("funcs.php");

// 1) POST以外は拒否
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// 2) CSRFトークン検証（funcs.phpの既存関数を使用）
$csrf = $_POST['csrf'] ?? '';
if (!check_csrf_token($csrf)) {
    http_response_code(403);
    exit('CSRF token invalid');
}

// 3) 入力受取（トリムのみ）
$lid = trim($_POST["lid"] ?? '');
$lpw = $_POST["lpw"] ?? '';

// 4) 形式バリデーション（最低限）
if ($lid === '' || $lpw === '') {
    // 直接echoせず、ログだけ残して汎用文言
    error_log('Login validation error: empty lid or lpw');
    echo "ログイン情報が正しくありません";
    exit;
}

// 5) DB接続
$pdo = db_conn();

// 6) 認証クエリ（lidはユニーク想定）
$sql = "SELECT id, user_name, lpw /* 必要な列のみ */ FROM user_table WHERE lid = :lid LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':lid', $lid, PDO::PARAM_STR);

$status = $stmt->execute();
if (!$status) {
    sql_error($stmt);
}

$val = $stmt->fetch();

// 7) パスワード検証
if ($val && password_verify($lpw, $val["lpw"])) {

    // ★ 固定化対策：まずID再生成
    session_regenerate_id(true);

    // 8) セッション情報を最小限に格納
    $_SESSION["chk_ssid"]  = session_id();
    $_SESSION["user_name"] = $val["user_name"];
    $_SESSION["user_id"]   = $val["id"];

    // （任意）最終ログイン時刻の更新や失敗回数リセットはここで

    redirect("index.php"); // funcs.phpのredirectはexitする
} else {
    // 失敗：詳細は出さない（存在しないlidか誤PWかは伏せる）
    // （任意）失敗回数カウント・しきい値超過で一時ロック
    echo "ログイン情報が正しくありません";
    exit;
}
