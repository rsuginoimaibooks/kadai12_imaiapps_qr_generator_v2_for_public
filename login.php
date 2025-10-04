<?php require_once("funcs.php"); ?>
<?php
// 既ログインならトップへ
if (isset($_SESSION["chk_ssid"]) && $_SESSION["chk_ssid"] === session_id()) {
    redirect("index.php");
}
// CSRFトークン発行
$csrf = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>今井書店アプリ商品ページダイレクトQRジェネレーター・ログイン</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white shadow-xl rounded-lg p-8 w-full max-w-md">
        <h2 class="text-xl font-semibold text-center text-gray-700 mb-2 tracking-wide">
            今井書店アプリ商品ページダイレクトQRジェネレーター
        </h2>
        <h1 class="text-2xl font-bold text-center text-gray-800 mb-6">🔑 ログイン</h1>

        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 p-3 text-red-700 text-sm">
                <?= h($_SESSION['flash_error']) ?>
            </div>
            <?php unset($_SESSION['flash_error']); ?>
        <?php endif; ?>

        <form action="login_act.php" method="POST" class="space-y-4" autocomplete="on" novalidate>
            <!-- CSRF（必須） -->
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">

            <div>
                <label for="lid" class="block text-gray-700 font-medium mb-1">ログインID</label>
                <input
                    id="lid"
                    type="text"
                    name="lid"
                    required
                    autocomplete="username"
                    autofocus
                    class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400"
                >
            </div>

            <div>
                <label for="lpw" class="block text-gray-700 font-medium mb-1">パスワード</label>
                <input
                    id="lpw"
                    type="password"
                    name="lpw"
                    required
                    autocomplete="current-password"
                    class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-400"
                >
            </div>

            <button
                type="submit"
                class="w-full bg-blue-500 text-white py-2 rounded-md hover:bg-blue-600 transition duration-200"
            >
                ログイン
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-gray-600">
            アカウントをお持ちでない方は
            <a href="register.php" class="text-blue-500 hover:underline">新規登録はこちら</a>
        </p>
    </div>
</body>
</html>
