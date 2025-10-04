<?php
session_start();
require_once("funcs.php");
sschk();
$pdo = db_conn();

// ===== ページネーション =====
$perPage = 20;

// 総件数
try {
    $total = (int)$pdo->query("SELECT COUNT(*) FROM qrlist_table")->fetchColumn();
} catch (PDOException $e) {
    error_log("QR count error: " . $e->getMessage());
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

// データ取得（staff は廃止）
$sql = "SELECT id, store, isbn, memo, url, created_at
        FROM qrlist_table
        ORDER BY created_at DESC
        LIMIT :limit OFFSET :offset";
try {
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("QR list error: " . $e->getMessage());
    http_response_code(500);
    exit("エラーが発生しました。");
}

// 表示範囲
$from = ($total === 0) ? 0 : ($offset + 1);
$to   = min($total, $offset + count($rows));

// CSRF（削除フォーム用）
$csrf = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>QR一覧 | 今井書店アプリ商品ページダイレクトQRジェネレーター</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>.break-any{word-break:break-word;overflow-wrap:anywhere;}</style>
</head>
<body class="bg-green-50 min-h-screen p-6">
    <div class="max-w-6xl mx-auto bg-white shadow-lg rounded-lg p-6 border border-green-200">
        <div class="flex items-center justify-between mb-4">
            <h1 class="text-2xl font-bold text-gray-800">📋 QR一覧</h1>
            <!-- 新規作成ボタンは不要との要望で削除 -->
        </div>

        <h2 class="text-sm text-green-700 mb-2">
            今井書店アプリ商品ページダイレクトQRジェネレーター
        </h2>

        <p class="text-sm text-gray-600 mb-3">
            全<?= h($total) ?>件中、<?= h($from) ?>〜<?= h($to) ?>件を表示
        </p>

        <div class="overflow-x-auto">
            <table class="w-full table-auto border-collapse text-sm">
                <thead>
                    <tr class="bg-gray-200 text-gray-700">
                        <th class="px-3 py-2 text-left">ID</th>
                        <th class="px-3 py-2 text-left">店舗名</th>
                        <th class="px-3 py-2 text-left">ISBN</th>
                        <th class="px-3 py-2 text-left">メモ</th>
                        <th class="px-3 py-2 text-left">商品URL / QR</th>
                        <th class="px-3 py-2 text-left">登録日時</th>
                        <th class="px-3 py-2 text-left">操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="7" class="px-3 py-6 text-center text-gray-500">データがありません</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row):
                            $url = (string)$row['url'];
                            $qr_api = 'https://api.qrserver.com/v1/create-qr-code/';
                            $qr_img = $qr_api . '?format=png&size=300x300&data=' . rawurlencode($url);
                        ?>
                        <tr class="border-b hover:bg-gray-50 align-top">
                            <td class="px-3 py-2"><?= h($row['id']) ?></td>
                            <td class="px-3 py-2"><?= h($row['store']) ?></td>
                            <td class="px-3 py-2"><?= h($row['isbn']) ?></td>
                            <td class="px-3 py-2"><?= nl2br(h($row['memo'])) ?></td>
                            <td class="px-3 py-2 break-any">
                                <div class="space-y-2">
                                    <div>
                                        <a class="text-green-700 underline" href="<?= h($url) ?>" target="_blank" rel="noopener">
                                            <?= h($url) ?>
                                        </a>
                                    </div>
                                    <div class="flex items-start gap-3">
                                        <img src="<?= h($qr_img) ?>" alt="QR" class="w-20 h-20 border">
                                        <div class="flex flex-col gap-2">
                                            <a href="<?= h($qr_img) ?>" download="qr_<?= h($row['id']) ?>.png"
                                               class="inline-block bg-green-500 text-white px-3 py-1 rounded hover:bg-green-600 text-xs">
                                               QR画像をダウンロード
                                            </a>
                                            <a href="<?= h($qr_img) ?>" target="_blank" rel="noopener"
                                               class="inline-block bg-gray-200 text-gray-800 px-3 py-1 rounded hover:bg-gray-300 text-xs">
                                               別タブで表示
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2 whitespace-nowrap"><?= h($row['created_at']) ?></td>
                            <td class="px-3 py-2 whitespace-nowrap">
                                <a href="update_view.php?id=<?= h($row['id']) ?>"
                                   class="text-green-700 hover:underline">編集</a>
                                <form action="delete.php" method="POST" class="inline" onsubmit="return confirm('本当に削除しますか？');">
                                    <input type="hidden" name="id" value="<?= h($row['id']) ?>">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <button type="submit" class="text-red-600 hover:underline ml-2">削除</button>
                                </form>
                            </td>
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

        <p class="mt-6 text-center text-sm text-gray-600">
            <a href="index.php" class="text-green-700 hover:underline">ホームに戻る</a>
        </p>
    </div>
</body>
</html>
