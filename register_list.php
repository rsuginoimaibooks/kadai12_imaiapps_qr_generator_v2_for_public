<?php
session_start();
require_once("funcs.php");
sschk(); // ログイン必須

$pdo = db_conn();

// ===== ページネーション（総件数→最大ページ→現在ページをクランプ） =====
$perPage = 20;

// 総件数
try {
    $total = (int)$pdo->query("SELECT COUNT(*) FROM user_table")->fetchColumn();
} catch (PDOException $e) {
    error_log("User count error: " . $e->getMessage());
    http_response_code(500);
    exit("エラーが発生しました。");
}

$maxPage = max(1, (int)ceil($total / $perPage));

// 要求ページ（未指定・不正は1）
$page = isset($_GET['p']) && ctype_digit((string)$_GET['p']) ? (int)$_GET['p'] : 1;
// クランプ
if ($page < 1) $page = 1;
if ($page > $maxPage) $page = $maxPage;

$offset = ($page - 1) * $perPage;

// データ取得（必要な列だけ）
$sql = "SELECT id, user_name, lid, created_at
        FROM user_table
        ORDER BY created_at DESC
        LIMIT :limit OFFSET :offset";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("User list error: " . $e->getMessage());
    http_response_code(500);
    exit("エラーが発生しました。");
}

// 表示範囲
$from = ($total === 0) ? 0 : ($offset + 1);
$to   = min($total, $offset + count($users));
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>ユーザー一覧・今井書店アプリ商品ページダイレクトQRジェネレーター</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen p-6">
    <div class="max-w-5xl mx-auto bg-white shadow-lg rounded-lg p-6">
        <div class="flex items-center justify-between mb-4">
            <h1 class="text-2xl font-bold text-gray-800">👥 登録ユーザー一覧</h1>
            <a href="index.php" class="bg-gray-200 text-gray-800 px-4 py-2 rounded hover:bg-gray-300">ホーム</a>
        </div>

        <h2 class="text-sm text-gray-600 mb-1">
            今井書店アプリ商品ページダイレクトQRジェネレーター
        </h2>

        <p class="text-sm text-gray-600 mb-3">
            全<?= h($total) ?>件中、<?= h($from) ?>〜<?= h($to) ?>件を表示
        </p>

        <div class="overflow-x-auto">
            <table class="w-full table-auto border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-200 text-gray-700">
                        <th class="px-4 py-2 text-left">ID</th>
                        <th class="px-4 py-2 text-left">ユーザー名</th>
                        <th class="px-4 py-2 text-left">ログインID</th>
                        <th class="px-4 py-2 text-left">パスワード</th>
                        <th class="px-4 py-2 text-left">登録日時</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">ユーザーがいません</td></tr>
                    <?php else: ?>
                        <?php foreach ($users as $user): ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-4 py-2"><?= h($user['id']) ?></td>
                            <td class="px-4 py-2"><?= h($user['user_name']) ?></td>
                            <td class="px-4 py-2"><?= h($user['lid']) ?></td>
                            <td class="px-4 py-2">
                                <span title="パスワードは非表示" class="text-gray-500">🔒</span>
                            </td>
                            <td class="px-4 py-2 whitespace-nowrap"><?= h($user['created_at']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ページナビ -->
        <div class="flex items-center justify-center gap-2 mt-6">
            <?php if ($page > 1): ?>
                <a class="px-3 py-1 border rounded hover:bg-gray-100" href="?p=1">« 最初</a>
                <a class="px-3 py-1 border rounded hover:bg-gray-100" href="?p=<?= h($page-1) ?>">‹ 前へ</a>
            <?php else: ?>
                <span class="px-3 py-1 border rounded text-gray-400">« 最初</span>
                <span class="px-3 py-1 border rounded text-gray-400">‹ 前へ</span>
            <?php endif; ?>

            <span class="px-3 py-1">Page <?= h($page) ?> / <?= h($maxPage) ?></span>

            <?php if ($page < $maxPage): ?>
                <a class="px-3 py-1 border rounded hover:bg-gray-100" href="?p=<?= h($page+1) ?>">次へ ›</a>
                <a class="px-3 py-1 border rounded hover:bg-gray-100" href="?p=<?= h($maxPage) ?>">最後 »</a>
            <?php else: ?>
                <span class="px-3 py-1 border rounded text-gray-400">次へ ›</span>
                <span class="px-3 py-1 border rounded text-gray-400">最後 »</span>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
