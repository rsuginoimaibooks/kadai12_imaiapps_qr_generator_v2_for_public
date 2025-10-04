<?php
/**
 * =========================================
 * File: funcs.php
 * 共通関数モジュール
 * 
 * 【役割】
 *  - XSS対策用関数
 *  - CSRF対策用関数
 *  - DB接続関数
 *  - SQLエラー処理関数
 *  - リダイレクト関数
 *  - セッション認証チェック関数
 * 
 * 【全体の処理フロー（モジュール呼び出しの流れ）】
 * 
 * 1. index.php / 各処理ファイルで `require_once("funcs.php")` を呼び出す
 * 2. セッション開始（必要に応じて funcs.php 内で管理）
 * 3. DB接続は db_conn() を利用
 * 4. HTML出力時は h() を利用してXSS対策
 * 5. POST送信時は CSRFトークンを生成/検証
 * 6. ユーザーログイン後は sschk() でセッション認証
 * 7. SQLエラー発生時は sql_error() で処理
 * 8. 処理終了後は redirect() で画面遷移
 * =========================================
 */

// セッション開始
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --------------------------------------------------
// XSS対策
// --------------------------------------------------
function h($str){
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// --------------------------------------------------
// CSRF対策
// --------------------------------------------------
function generate_csrf_token() {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}

function check_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// --------------------------------------------------
// DB接続
// --------------------------------------------------
function db_conn(){
    try {
        if($_SERVER["HTTP_HOST"] === "localhost"){
            $db_name = "----------";
            $db_id   = "----------";
            $db_pw   = "----------";
            $db_host = "----------";
        } else {
            $db_name = "----------";
            $db_id   = "----------";
            $db_pw   = "----------";
            $db_host = "----------";
        }

        $dsn = "mysql:dbname={$db_name};charset=utf8mb4;host={$db_host}";
        $pdo = new PDO($dsn, $db_id, $db_pw, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        error_log("DB Connection Error: ".$e->getMessage());
        exit("DB接続エラーが発生しました。");
    }
}

// --------------------------------------------------
// SQLエラー処理
// --------------------------------------------------
function sql_error($stmt) {
    $error = $stmt->errorInfo();
    error_log("SQL Error: ".$error[2]);
    exit("データベースエラーが発生しました。");
}

// --------------------------------------------------
// リダイレクト
// --------------------------------------------------
function redirect($file_name) {
    header("Location: ".$file_name);
    exit();
}

// --------------------------------------------------
// セッション認証チェック
// --------------------------------------------------
function sschk(){
    if (!isset($_SESSION["chk_ssid"]) || $_SESSION["chk_ssid"] != session_id()) {
        exit("LOGIN ERROR");
    } else {
        session_regenerate_id(true);
        $_SESSION["chk_ssid"] = session_id();
    }
}
