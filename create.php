<?php
session_start();
require_once("funcs.php");
sschk();
$csrf = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8" />
  <title>データ登録 | 今井書店アプリ商品ページダイレクトQRジェネレーター</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <style>.break-any{word-break:break-word;overflow-wrap:anywhere;}</style>
</head>
<body class="bg-gray-100 min-h-screen flex items-center justify-center">
  <div class="bg-white shadow-xl rounded-lg p-8 w-full max-w-3xl">
    <header class="mb-6 text-center">
      <h2 class="text-xl font-semibold text-gray-700 tracking-wide">
        今井書店アプリ商品ページダイレクトQRジェネレーター
      </h2>
      <h1 class="text-2xl font-bold text-gray-800 mt-2">📦 QRの新規作成</h1>
      <p class="text-sm text-gray-600 mt-3 leading-relaxed">
        今井書店アプリの商品ページへダイレクトで飛ばせるQRコードを作成することができます。<br>
        店頭POPなどのご利用いただけます。
      </p>
    </header>

    <!-- すべて中央寄せの1カラム構成 -->
    <div class="max-w-lg mx-auto">
      <!-- 入力 -->
      <form id="appqr" class="space-y-5 text-center" autocomplete="off">
        <input type="hidden" name="csrf" id="csrf" value="<?= h($csrf) ?>">

        <!-- 店舗名 -->
        <div class="text-left">
          <label for="store" class="block text-gray-700 font-medium mb-1 text-center">
            店舗名 <span class="text-red-500 font-semibold">(必須)</span>
          </label>
          <select id="store" name="store" required
            class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-400">
            <option value="">選択してください</option>
            <option>今井書店吉成店</option><option>今井書店湖山店</option><option>今井書店倉吉店</option>
            <option>今井書店倉吉パープルタウン店</option><option>今井書店本の学校今井ブックセンター</option>
            <option>今井書店錦町店</option><option>今井書店MEGAドン・キホーテ米子店</option>
            <option>今井書店安来プラーナ店</option><option>今井書店松江本店</option>
            <option>今井書店学園通り店</option><option>今井書店出雲店</option>
            <option>今井書店木次マルシェリーズ店</option><option>今井書店営業推進グループ</option>
            <option>今井書店鳥取倉吉外商部</option><option>今井書店米子外商部</option>
            <option>今井書店松江外商部</option><option>今井書店出雲外商部</option>
            <option>今井書店浜田外商部</option><option>今井書店その他の部署</option><option>今井書店管理本部</option>
          </select>
        </div>

        <!-- メモ（店舗名とISBNの間へ移動） -->
        <div class="text-left">
          <label for="memo" class="block text-gray-700 font-medium mb-1 text-center">
            メモ（書名など） <span class="text-gray-500 font-normal">(任意)</span>
          </label>
          <textarea id="memo" name="memo" maxlength="200"
            class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-400"
            placeholder="例）○○文庫／○○フェア用 など"></textarea>
        </div>

        <!-- ISBN -->
        <div class="text-left">
          <label for="isbn" class="block text-gray-700 font-medium mb-1 text-center">
            ISBN <span class="text-red-500 font-semibold">(必須)</span>
          </label>
          <input type="text" id="isbn" name="isbn" required inputmode="numeric" maxlength="20"
            pattern="^(\d[\d\-]{8,})$"
            class="w-full px-4 py-2 border rounded-md focus:outline-none focus:ring-2 focus:ring-emerald-400"
            placeholder="例）978-4-xx-xxxxx-x（ハイフン可）">
          <p class="text-xs text-gray-500 mt-1 text-center">例）978-4-xx-xxxxx-x（ハイフン可）</p>
        </div>

        <!-- 画像からISBNを推定（主導線ではない → 折りたたみ） -->
        <div class="text-left">
          <button type="button" id="toggleDetect"
            class="mx-auto inline-flex items-center gap-2 bg-emerald-500 text-white px-4 py-2 rounded-md hover:bg-emerald-600 transition">
            <span id="accIcon">＋</span> 画像からISBNを推定（任意）
          </button>

          <div id="detectPanel" class="hidden mt-3">
            <input type="file" id="bookImage" accept="image/*" class="block mx-auto">
            <div class="flex items-center justify-center gap-2 mt-3">
              <button type="button" id="detectIsbn"
                class="bg-emerald-500 text-white px-3 py-1 rounded hover:bg-emerald-600">
                画像からISBNを推定
              </button>
            </div>
            <div id="detectLog" class="text-xs text-gray-600 mt-2 text-center"></div>
          </div>
        </div>

        <!-- 保存ボタン（色を統一） -->
        <button type="button" id="save"
          class="w-full bg-emerald-500 text-white py-2 rounded-md hover:bg-emerald-600 transition">
          保存する
        </button>

        <p class="mt-4 text-center text-sm text-gray-600">
          <a href="index.php" class="text-emerald-600 hover:underline">ホームに戻る</a>
        </p>
      </form>

      <!-- 保存結果表示（中央） -->
      <aside class="mt-8">
        <div id="result" class="hidden p-4 border rounded bg-gray-50 text-center"></div>
      </aside>
    </div>
  </div>

<script>
$(function(){
  const $btnSave = $('#save');
  const $btnDetect = $('#detectIsbn');
  const $log = $('#detectLog');
  const $result = $('#result');
  const $panel = $('#detectPanel');
  const $accIcon = $('#accIcon');

  // 折りたたみトグル
  $('#toggleDetect').on('click', function(){
    $panel.toggleClass('hidden');
    $accIcon.text($panel.hasClass('hidden') ? '＋' : '－');
  });

  function showResult(res){
    $result.removeClass('hidden').html(
      '<div class="space-y-3">'+
        '<div><span class="font-medium">URL：</span>'+
          '<a class="text-emerald-600 underline break-any" target="_blank" rel="noopener" href="'+res.url+'">'+res.url+'</a>'+
        '</div>'+
        '<div><span class="font-medium">QR：</span><br>'+
          '<img src="'+res.qr_image+'" alt="QR" class="mt-2 inline-block border w-40 h-40" loading="lazy">'+
        '</div>'+
        '<div class="flex items-center justify-center gap-2">'+
          '<a href="'+res.downloadUrl+'" download="qr_'+res.id+'.png" class="bg-emerald-500 text-white px-3 py-1 rounded hover:bg-emerald-600 text-sm">QR画像をダウンロード</a>'+
          '<a href="'+res.qr_image+'" target="_blank" rel="noopener" class="bg-gray-200 text-gray-800 px-3 py-1 rounded hover:bg-gray-300 text-sm">別タブで表示</a>'+
        '</div>'+
      '</div>'
    );
  }

  async function detectISBN(){
    const f = $('#bookImage')[0].files?.[0];
    if(!f){ alert('画像を選択してください'); return null; }
    const fd = new FormData();
    fd.append('csrf',$('#csrf').val());
    fd.append('image', f);

    $btnDetect.prop('disabled',true).text('推定中…');
    $log.text('画像照合中…');

    try{
      const res = await fetch('isbn_from_image.php',{ method:'POST', body: fd, credentials:'same-origin' });
      const json = await res.json();
      if(!res.ok || !json.ok) throw new Error(json.error || ('HTTP '+res.status));
      // ISBN反映＆情報表示
      $('#isbn').val(json.isbn13 || '');
      $log.html(
        'ISBN: <b>'+(json.isbn13||'')+'</b><br>'+
        'タイトル: '+(json.title||'')+'<br>'+
        '著者: '+((json.authors||[]).join(', ')||'')+'<br>'+
        (json.infoLink?('<a class="text-emerald-600 underline" target="_blank" rel="noopener" href="'+json.infoLink+'">参考リンク</a><br>'):'')+
        (json.cover?('<img src="'+json.cover+'" alt="cover" class="mt-1 w-24 border mx-auto">'):'')
      );
      return json; // 成功
    }catch(e){
      alert('ISBN推定に失敗: '+e.message);
      $log.text('エラー: '+e.message);
      return null;
    }finally{
      $btnDetect.prop('disabled',false).text('画像からISBNを推定');
    }
  }

  function saveNow(){
    const store=$('#store').val().trim();
    const isbn=$('#isbn').val().trim();
    const memo=$('#memo').val().trim();
    const csrf=$('#csrf').val();

    // スタッフ名は不要 → バリデーションも除外
    if(!store||!isbn){
      alert('店舗名・ISBNは必須です');
      return;
    }

    $btnSave.prop('disabled',true).text('保存中…');

    // サーバ側の互換のため、staff を空文字で送る（save.php が要求する場合の保険）
    $.ajax({
      url:'save.php', type:'POST', dataType:'json',
      data:{store, isbn, memo, csrf, staff: ''},
      success:function(res){
        if(res && res.ok){
          showResult(res);
          $('#appqr')[0].reset();
          $log.text('');
          alert('保存しました！');
        }else{
          alert(res && res.error ? res.error : '保存に失敗しました');
        }
      },
      error:function(xhr){
        let msg='保存に失敗しました';
        try{ const r=JSON.parse(xhr.responseText); if(r && r.error) msg=r.error; }catch(e){}
        alert(msg);
      },
      complete:function(){ $btnSave.prop('disabled',false).text('保存する'); }
    });
  }

  // イベント
  $('#detectIsbn').on('click', async ()=>{ await detectISBN(); });
  $('#save').on('click', saveNow);
});
</script>
</body>
</html>
