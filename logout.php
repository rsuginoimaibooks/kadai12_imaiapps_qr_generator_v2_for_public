<?php
session_start();
require_once("funcs.php");

// 1) POSTメソッド以外は拒否
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// 2) CSRFトークン検証
$csrf = $_POST['csrf'] ?? '';
if (!check_csrf_token($csrf)) {
    http_response_code(403);
    exit('CSRF token invalid');
}

// 3) セッション変数を空に
$_SESSION = [];

// 4) セッションCookieの削除
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// 5) セッションを破棄
session_destroy();

// 6) ログイン画面へリダイレクト
redirect("login.php");
