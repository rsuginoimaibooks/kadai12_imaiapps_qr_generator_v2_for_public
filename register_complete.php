<?php require_once("funcs.php"); ?>
<?php
// 既ログインならトップへ（任意）
if (isset($_SESSION["chk_ssid"]) && $_SESSION["chk_ssid"] === session_id()) {
    redirect("index.php");
}

// （任意）register_act.phpで $_SESSION['registered'] = true; している場合だけ表示
// if (empty($_SESSION['registered'])) { redirect('register.php'); }
// unset($_SESSION['registered']);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>登録完了・今井書店アプリ商品ページダイレクトQRジェネレーター</title>
    <meta name="robots" content="noindex"> <!-- 任意: 検索除外 -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white shadow-xl rounded-lg p-8 w-full max-w-md text-center">
        <h2 class="text-xl font-semibold text-gray-700 mb-2 tracking-wide">
            今井書店アプリ商品ページダイレクトQRジェネレーター
        </h2>
        <h1 class="text-2xl font-bold text-gray-800 mb-6">✅ 登録完了</h1>

        <p class="text-gray-700 mb-4">ユーザー登録が正常に完了しました。</p>
        <p class="text-gray-600 mb-6">ログイン画面からアプリをご利用ください。</p>

        <a href="login.php"
           class="inline-block bg-blue-500 text-white px-6 py-2 rounded-md hover:bg-blue-600 transition duration-200">
            ログイン画面へ
        </a>
    </div>
</body>
</html>
