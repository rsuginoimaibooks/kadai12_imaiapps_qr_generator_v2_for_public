<?php
session_start();
require_once("funcs.php");
sschk(); // セッションチェック

$user_name = $_SESSION["user_name"] ?? "ゲスト";
$csrf = generate_csrf_token(); // ← ログアウトPOST用
$is_admin = ($_SESSION['role'] ?? '') === 'admin'; // 任意：管理者判定
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>今井書店アプリ商品ページダイレクトQRジェネレーター・ホーム</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-green-50 min-h-screen flex items-center justify-center">
    <div class="bg-white shadow-xl rounded-lg p-8 w-full max-w-md text-center border border-green-200">
        <h2 class="text-xl font-semibold text-green-700 mb-2 tracking-wide">
            今井書店アプリ商品ページダイレクトQRジェネレーター
        </h2>
        <h1 class="text-2xl font-bold text-gray-800 mb-6">📚 ホーム画面</h1>

        <p class="text-gray-700 mb-4">
            ようこそ、<span class="font-semibold text-green-600"><?= h($user_name) ?></span> さん！
        </p>
        <p class="text-gray-600 mb-6">ここからQRコードの生成や管理ができます。</p>

        <div class="space-y-4">
            <!-- QRコード作成 -->
            <a href="create.php"
               class="block bg-green-500 text-white py-2 rounded-md hover:bg-green-600 transition duration-200">
               QRコードを作成する
            </a>

            <!-- QR一覧表示 -->
            <a href="view.php"
               class="block bg-green-500 text-white py-2 rounded-md hover:bg-green-600 transition duration-200">
               QR一覧を見る
            </a>

            <!-- ユーザー一覧表示（任意：管理者のみ） -->
            <?php if ($is_admin): ?>
            <a href="register_list.php"
               class="block bg-green-500 text-white py-2 rounded-md hover:bg-green-600 transition duration-200">
               ユーザー一覧を見る
            </a>
            <?php endif; ?>

            <!-- ログアウト：POST + CSRF（目立たないリンク風） -->
            <div class="pt-3">
                <form action="logout.php" method="POST" class="inline">
                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                    <button type="submit"
                            class="text-sm text-green-600 hover:text-green-800 underline bg-transparent p-0 m-0">
                        ログアウト
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
