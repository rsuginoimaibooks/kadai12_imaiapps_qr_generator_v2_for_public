<?php
require_once("funcs.php");

// 1) POSTのみ許可
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// 2) CSRF検証（register.php 側で hidden にセット）
$csrf = $_POST['csrf'] ?? '';
if (!check_csrf_token($csrf)) {
    http_response_code(403);
    exit('CSRF token invalid');
}

// 共有: 簡易エラーレンダラ（最小限・据え置き方針）
function render_errors_and_exit(array $messages): void {
    http_response_code(400);
    echo "<h2>入力エラーがあります</h2><ul>";
    foreach ($messages as $msg) {
        echo "<li>" . h($msg) . "</li>";
    }
    echo "</ul><p><a href='register.php'>戻る</a></p>";
    exit();
}

// 3) 入力受け取り（trim）
//    任意で全角スペースを半角に詰めるなどの軽い正規化（ユーザー名のみ）
$user_name = trim($_POST["user_name"] ?? "");
$user_name = preg_replace('/\s+/u', ' ', $user_name); // 連続空白を1つに
$lid       = trim($_POST["lid"] ?? "");
$lpw       = $_POST["lpw"] ?? "";

// 4) 入力バリデーション（サーバー側）
$errors = [];

// ユーザー名：2〜20文字
$len = mb_strlen($user_name);
if ($len < 2 || $len > 20) {
    $errors[] = "ユーザー名は2〜20文字で入力してください。";
}

// ログインID：半角英数字4〜16文字
if (!preg_match("/^[a-zA-Z0-9]{4,16}$/", $lid)) {
    $errors[] = "ログインIDは半角英数字4〜16文字で入力してください。";
}

// パスワード：英字と数字を含む8文字以上
if (!preg_match("/^(?=.*[a-zA-Z])(?=.*\d)[a-zA-Z\d]{8,}$/", $lpw)) {
    $errors[] = "パスワードは英字と数字を含む8文字以上で入力してください。";
}

if (!empty($errors)) {
    render_errors_and_exit($errors);
}

// 5) DB接続
$pdo = db_conn();

// 6) 事前重複チェック（UNIQUE違反は後段でも捕捉）
try {
    $chk = $pdo->prepare("SELECT 1 FROM user_table WHERE lid = :lid LIMIT 1");
    $chk->bindValue(':lid', $lid, PDO::PARAM_STR);
    $chk->execute();
    if ($chk->fetch()) {
        render_errors_and_exit(["そのログインIDは既に使用されています。別のIDをご利用ください。"]);
    }
} catch (PDOException $e) {
    error_log('Register precheck error: ' . $e->getMessage());
    http_response_code(500);
    exit("<h2>エラーが発生しました</h2><p>時間をおいて再度お試しください。</p>");
}

// 7) パスワードハッシュ
$hashed_pw = password_hash($lpw, PASSWORD_DEFAULT);

// 8) 登録（UNIQUE違反を含め例外捕捉）
try {
    $sql = "INSERT INTO user_table (user_name, lid, lpw, created_at)
            VALUES (:user_name, :lid, :lpw, NOW())";
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':user_name', $user_name, PDO::PARAM_STR);
    $stmt->bindValue(':lid', $lid, PDO::PARAM_STR);
    $stmt->bindValue(':lpw', $hashed_pw, PDO::PARAM_STR);
    $stmt->execute();

    redirect("register_complete.php");
} catch (PDOException $e) {
    // SQLSTATE 23000: 制約違反（UNIQUEなど）
    if ($e->getCode() === '23000') {
        render_errors_and_exit(["そのログインIDは既に使用されています。別のIDをご利用ください。"]);
    }
    error_log('Register SQL Error: ' . $e->getMessage());
    http_response_code(500);
    exit("<h2>エラーが発生しました</h2><p>時間をおいて再度お試しください。</p>");
}
