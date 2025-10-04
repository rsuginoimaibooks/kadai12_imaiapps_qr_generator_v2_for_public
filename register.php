<?php require_once("funcs.php"); ?>
<?php
// 既ログインならトップへ（任意）
if (isset($_SESSION["chk_ssid"]) && $_SESSION["chk_ssid"] === session_id()) {
    redirect("index.php");
}
$csrf = generate_csrf_token(); // CSRFトークン発行
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>今井書店アプリ商品ページダイレクトQRジェネレーター・新規登録</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="bg-white shadow-xl rounded-lg p-8 w-full max-w-md">
        <h2 class="text-xl font-semibold text-center text-gray-700 mb-2 tracking-wide">
            今井書店アプリ商品ページダイレクトQRジェネレーター
        </h2>
        <h1 class="text-2xl font-bold text-center text-gray-800 mb-6">✨ 新規登録</h1>

        <form action="register_act.php" method="POST" class="space-y-6" id="registerForm" autocomplete="on" novalidate>
            <!-- CSRF（必須） -->
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">

            <!-- ユーザー名 -->
            <div>
                <label for="user_name" class="block text-gray-700 font-medium mb-1">ユーザー名</label>
                <input
                    type="text"
                    name="user_name"
                    id="user_name"
                    required
                    minlength="2"
                    maxlength="20"
                    autocomplete="name"
                    autocapitalize="none"
                    spellcheck="false"
                    class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-400"
                >
                <p class="text-sm text-gray-500 mt-1">※ 2〜20文字以内。漢字・ひらがな・カタカナ・英数字が使用できます。</p>
                <p id="userNameError" class="text-sm text-red-500 mt-1 hidden">ユーザー名は2〜20文字で入力してください。</p>
            </div>

            <!-- ログインID -->
            <div>
                <label for="lid" class="block text-gray-700 font-medium mb-1">ログインID</label>
                <input
                    type="text"
                    name="lid"
                    id="lid"
                    required
                    pattern="^[a-zA-Z0-9]{4,16}$"
                    minlength="4"
                    maxlength="16"
                    inputmode="latin"
                    autocomplete="username"
                    autocapitalize="none"
                    spellcheck="false"
                    class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-400"
                >
                <p class="text-sm text-gray-500 mt-1">※ 半角英数字4〜16文字。記号は使用できません。</p>
                <p id="lidError" class="text-sm text-red-500 mt-1 hidden">ログインIDは半角英数字4〜16文字で入力してください。</p>
            </div>

            <!-- パスワード -->
            <div>
                <label for="lpw" class="block text-gray-700 font-medium mb-1">パスワード</label>
                <input
                    type="password"
                    name="lpw"
                    id="lpw"
                    required
                    minlength="8"
                    pattern="(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}"
                    autocomplete="new-password"
                    class="w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-400"
                >
                <p class="text-sm text-gray-500 mt-1">※ 半角英数字8文字以上。英字と数字を両方含めてください。</p>
                <p id="lpwError" class="text-sm text-red-500 mt-1 hidden">パスワードは英字と数字を含む8文字以上で入力してください。</p>
            </div>

            <button type="submit"
                class="w-full bg-emerald-500 text-white py-2 rounded-md hover:bg-emerald-600 transition duration-200">
                登録する
            </button>
        </form>

        <p class="mt-4 text-center text-sm text-gray-600">
            すでにアカウントをお持ちの方は
            <a href="login.php" class="text-emerald-600 hover:underline">ログインはこちら</a>
        </p>
    </div>

    <noscript>
        <p class="text-center text-red-600 mt-4">JavaScriptが無効です。入力チェックはサーバー側のみで行われます。</p>
    </noscript>

    <script>
        const userName = document.getElementById("user_name");
        const lid = document.getElementById("lid");
        const lpw = document.getElementById("lpw");

        const userNameError = document.getElementById("userNameError");
        const lidError = document.getElementById("lidError");
        const lpwError = document.getElementById("lpwError");

        userName.addEventListener("input", () => {
            const valid = userName.value.length >= 2 && userName.value.length <= 20;
            userNameError.classList.toggle("hidden", valid);
        });

        lid.addEventListener("input", () => {
            const regex = /^[a-zA-Z0-9]{4,16}$/;
            lidError.classList.toggle("hidden", regex.test(lid.value));
        });

        lpw.addEventListener("input", () => {
            const regex = /^(?=.*[a-zA-Z])(?=.*\d)[a-zA-Z\d]{8,}$/;
            lpwError.classList.toggle("hidden", regex.test(lpw.value));
        });

        document.getElementById("registerForm").addEventListener("submit", (e) => {
            if (!userName.value || userName.value.length < 2 || userName.value.length > 20 ||
                !/^[a-zA-Z0-9]{4,16}$/.test(lid.value) ||
                !/^(?=.*[a-zA-Z])(?=.*\d)[a-zA-Z\d]{8,}$/.test(lpw.value)) {
                e.preventDefault(); // フォーム送信を防止
            }
        });
    </script>
</body>
</html>
