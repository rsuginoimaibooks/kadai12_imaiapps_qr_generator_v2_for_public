<?php
session_start();
require_once("funcs.php");
sschk();

$id = $_GET["id"] ?? '';
if (!ctype_digit((string)$id)) {
    http_response_code(422);
    exit('ParamError');
}
$id = (int)$id;

$pdo = db_conn();
// staff は廃止 → 取得対象から除外
$sql = "SELECT id, store, isbn, memo, url, created_at FROM qrlist_table WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$status = $stmt->execute();
if ($status === false) {
    sql_error($stmt);
}
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    http_response_code(404);
    exit('RecordNotFound');
}

$csrf = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <title>QR更新 | 今井書店アプリ商品ページダイレクトQRジェネレーター</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      // 簡易プレビュー用：ISBN変更→URL＆QR更新
      function updatePreview() {
        const isbnRaw = document.getElementById('isbn').value;
        const digits = isbnRaw.replace(/[^0-9]/g, '');
        const url = digits.length ? ("https://app.bsap.jp/bookstore/page?corp=1&type=product&id=" + encodeURIComponent(digits)) : "";
        const a = document.getElementById('url_link');
        const qr = document.getElementById('qr_img');
        if (url) {
          a.textContent = url;
          a.href = url;
          // 外部APIでQR生成（保存なし）
          qr.src = "https://api.qrserver.com/v1/create-qr-code/?format=png&size=300x300&data=" + encodeURIComponent(url);
        } else {
          a.textContent = "—";
          a.removeAttribute('href');
          qr.removeAttribute('src');
        }
      }
    </script>
</head>
<body class="bg-green-50 min-h-screen flex items-center justify-center p-4">
  <div class="bg-white shadow-xl rounded-lg p-6 w-full max-w-3xl border border-green-200">
    <div class="flex items-start gap-6 flex-col md:flex-row">
      <div class="flex-1 w-full">
        <h2 class="text-sm text-green-700 mb-1">
          今井書店アプリ商品ページダイレクトQRジェネレーター
        </h2>
        <h1 class="text-2xl font-bold text-gray-800 mb-6">✏️ QR情報の更新</h1>

        <form action="update.php" method="POST" class="space-y-4" autocomplete="off">
            <input type="hidden" name="id" value="<?= h($row['id']) ?>">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>"><!-- フィールド名は 'csrf' で統一 -->

            <!-- 店舗名 -->
            <div>
                <label class="block text-gray-700 font-medium mb-1 text-center" for="store">店舗名</label>
                <select id="store" name="store" required
                        class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    <?php
                      $stores = [
                        "今井書店吉成店","今井書店湖山店","今井書店倉吉店","今井書店倉吉パープルタウン店",
                        "今井書店本の学校今井ブックセンター","今井書店錦町店","今井書店MEGAドン・キホーテ米子店",
                        "今井書店安来プラーナ店","今井書店松江本店","今井書店学園通り店","今井書店出雲店",
                        "今井書店木次マルシェリーズ店","今井書店営業推進グループ","今井書店鳥取倉吉外商部",
                        "今井書店米子外商部","今井書店松江外商部","今井書店出雲外商部","今井書店浜田外商部",
                        "今井書店その他の部署","今井書店管理本部"
                      ];
                      $current = (string)$row['store'];
                      echo '<option value="">選択してください</option>';
                      foreach ($stores as $s) {
                          $sel = ($s === $current) ? ' selected' : '';
                          echo '<option value="'.h($s).'"'.$sel.'>'.h($s).'</option>';
                      }
                    ?>
                </select>
            </div>

            <!-- ISBN -->
            <div>
                <label class="block text-gray-700 font-medium mb-1 text-center" for="isbn">ISBN</label>
                <input type="text" id="isbn" name="isbn" required
                       inputmode="numeric"
                       pattern="^(\d[\d\-]{8,})$"  <!-- 数字とハイフン可。サーバ側で13桁正規化 -->
                       maxlength="20"
                       value="<?= h($row['isbn']) ?>"
                       oninput="updatePreview()"
                       class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-400"
                       placeholder="例）978-4-xx-xxxxx-x（ハイフン可）">
                <p class="text-xs text-gray-500 mt-1 text-center">例）978-4-xx-xxxxx-x（ハイフン可）</p>
            </div>

            <!-- メモ -->
            <div>
                <label class="block text-gray-700 font-medium mb-1 text-center" for="memo">メモ</label>
                <textarea id="memo" name="memo" maxlength="200"
                          class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-400"><?= h($row['memo']) ?></textarea>
            </div>

            <div class="flex gap-3">
              <button type="submit"
                      class="flex-1 bg-emerald-500 text-white py-2 rounded-md hover:bg-emerald-600 transition">
                更新する
              </button>
              <a href="view.php"
                 class="flex-1 text-center bg-gray-200 text-gray-800 py-2 rounded-md hover:bg-gray-300 transition">
                一覧へ戻る
              </a>
            </div>
        </form>
      </div>

      <!-- 右側プレビュー -->
      <aside class="w-full md:w-64 mt-6 md:mt-0">
        <div class="border rounded p-3 bg-gray-50">
          <div class="text-sm text-gray-700 font-semibold mb-2">プレビュー</div>
          <div class="text-xs text-gray-600 mb-2">商品URL</div>
          <div class="text-xs break-words">
            <a id="url_link" class="text-emerald-700 underline" href="<?= h($row['url']) ?>" target="_blank" rel="noopener">
              <?= h($row['url']) ?>
            </a>
          </div>
          <div class="mt-3">
            <img id="qr_img"
                 src="https://api.qrserver.com/v1/create-qr-code/?format=png&size=300x300&data=<?= rawurlencode((string)$row['url']) ?>"
                 alt="QR" class="w-40 h-40 border mx-auto">
          </div>
        </div>
      </aside>
    </div>
  </div>
  <script>updatePreview();</script>
</body>
</html>
