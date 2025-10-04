<?php
// isbn_from_image.php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/funcs.php';
sschk();
header('Content-Type: application/json; charset=UTF-8');

/* ===== 直貼りAPIキー（許可前提） ===== */
$GEMINI_API_KEY       = '----------';  // Gemini
$GOOGLE_BOOKS_API_KEY = '----------';  // Google Books

/* ===== 設定 ===== */
const MAX_UPLOAD_BYTES = 7_000_000;
const MAX_DIM          = 1600;
$PREFERRED_MODELS = ['gemini-2.5-pro', 'gemini-2.5-flash', 'gemini-1.5-flash'];
const CURL_UA = 'ImaiBooks-QR/1.0 (+https://imaibooks.co.jp)';

/* ===== ユーティリティ ===== */
function jexit(int $status, array $body): void {
  http_response_code($status);
  echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}
function only_digits(string $s): string { return preg_replace('/\D+/', '', $s); }
function is_valid_isbn13(string $d): bool {
  if (!preg_match('/^\d{13}$/', $d)) return false;
  $sum = 0;
  for ($i = 0; $i < 12; $i++) {
    $n = (int)$d[$i];
    $sum += ($i % 2 === 0) ? $n : $n * 3;
  }
  return ((10 - ($sum % 10)) % 10) === (int)$d[12];
}
function extract_isbn13_from_texts(string ...$texts): ?string {
  foreach ($texts as $t) {
    if (!$t) continue;
    if (preg_match('/(97[89][\d\-\s]{10,})/u', $t, $m)) {
      $digits = only_digits($m[1]);
      if (is_valid_isbn13($digits)) return $digits;
    }
  }
  return null;
}

/* ===== 前提チェック（メソッド/CSRF/キー） ===== */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') jexit(405, ['ok' => false, 'error' => 'Method Not Allowed']);
$csrf = $_POST['csrf'] ?? '';
if (!check_csrf_token($csrf)) jexit(403, ['ok' => false, 'error' => 'CSRF token invalid']);
if (!$GEMINI_API_KEY) jexit(500, ['ok' => false, 'error' => 'GEMINI_API_KEY 未設定']);
if (!$GOOGLE_BOOKS_API_KEY) jexit(500, ['ok' => false, 'error' => 'GOOGLE_BOOKS_API_KEY 未設定']);

/* ===== 画像検証 ===== */
if (empty($_FILES['image']) || !is_uploaded_file($_FILES['image']['tmp_name'])) {
  jexit(422, ['ok' => false, 'error' => '画像ファイルを指定してください']);
}
$err  = (int)($_FILES['image']['error'] ?? UPLOAD_ERR_OK);
$size = (int)($_FILES['image']['size'] ?? 0);
if ($err !== UPLOAD_ERR_OK) jexit(400, ['ok' => false, 'error' => 'アップロードに失敗しました']);
if ($size <= 0 || $size > MAX_UPLOAD_BYTES) jexit(413, ['ok' => false, 'error' => 'ファイルサイズ上限7MBを超えています']);

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($_FILES['image']['tmp_name']) ?: '';
$allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'];
if (!in_array($mime, $allowed, true)) {
  jexit(415, ['ok' => false, 'error' => '対応していない画像形式です']);
}

/* 画像→JPEG/RGB 化（GD） */
function load_as_image(string $path, string $mime) {
  return match ($mime) {
    'image/jpeg' => @imagecreatefromjpeg($path),
    'image/png'  => @imagecreatefrompng($path),
    'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : null,
    default      => null, // HEIC/HEIF は未対応
  };
}
$src = load_as_image($_FILES['image']['tmp_name'], $mime);
if (!$src) jexit(415, ['ok' => false, 'error' => "このサーバでは {$mime} を処理できません"]);

$w = imagesx($src); $h = imagesy($src);
$scale = max($w, $h) > MAX_DIM ? (MAX_DIM / max($w, $h)) : 1.0;
$nw = max(1, (int)floor($w * $scale));
$nh = max(1, (int)floor($h * $scale));

$dst = imagecreatetruecolor($nw, $nh);
imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

ob_start();
imagejpeg($dst, null, 92);
$image_bytes = ob_get_clean();

// リソース安全解放
if (is_resource($src)) imagedestroy($src);
if (is_resource($dst)) imagedestroy($dst);

if (!$image_bytes) jexit(500, ['ok' => false, 'error' => '画像の再エンコードに失敗しました']);
$base64 = base64_encode($image_bytes);

/* ===== Gemini呼び出し ===== */
function call_gemini_with_retry(string $apiKey, array $models, array $payload, int $maxRetries = 3): array {
  $backoff = 2.0; $lastErr = null;
  foreach (range(0, $maxRetries - 1) as $k) {
    foreach ($models as $model) {
      $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);
      $ch = curl_init($url);
      curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_TIMEOUT        => 45,
        CURLOPT_USERAGENT      => CURL_UA,
      ]);
      $res  = curl_exec($ch);
      $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
      $cerr = curl_error($ch);
      curl_close($ch);

      if ($res === false) { $lastErr = $cerr ?: 'curl error'; continue; }
      if ($http === 200) {
        $j = json_decode($res, true);
        if (json_last_error() === JSON_ERROR_NONE) return $j;
        $lastErr = 'invalid json';
        continue;
      }
      // レート/サーバ側エラーはバックオフして再試行
      if ($http === 429 || $http >= 500) { usleep((int)($backoff * 1_000_000)); $backoff *= 2; continue; }
      $lastErr = "HTTP {$http}: {$res}";
    }
    if ($k < $maxRetries - 1) { usleep((int)($backoff * 1_000_000)); $backoff *= 2; }
  }
  throw new RuntimeException('Gemini failed: ' . (is_string($lastErr) ? $lastErr : 'unknown'));
}

$prompt = "この画像は本の表紙です。以下の情報を最大3件まで **JSONのみ** で出力してください。
- title: 書名（読めた文字のみ。推測補完はしない）
- authors: 著者名の配列（不明なら空配列）
- publisher: 出版社名（不明なら空文字）";

$payload = [
  'generationConfig' => [
    'temperature' => 0.2,
    'response_mime_type' => 'application/json',
    'response_schema' => [
      'type' => 'object',
      'properties' => [
        'candidates' => [
          'type' => 'array',
          'items' => [
            'type' => 'object',
            'properties' => [
              'title'     => ['type' => 'string'],
              'authors'   => ['type' => 'array', 'items' => ['type' => 'string']],
              'publisher' => ['type' => 'string'],
            ],
            'required' => ['title', 'authors', 'publisher'],
          ],
        ],
      ],
      'required' => ['candidates'],
    ],
  ],
  'contents' => [[
    'parts' => [
      ['text' => $prompt],
      ['inline_data' => ['mime_type' => 'image/jpeg', 'data' => $base64]],
    ],
  ]],
];

try {
  $gemRes = call_gemini_with_retry($GEMINI_API_KEY, $PREFERRED_MODELS, $payload);
} catch (Throwable $e) {
  jexit(502, ['ok' => false, 'error' => 'Gemini呼び出しに失敗: ' . $e->getMessage()]);
}

$rawText = $gemRes['candidates'][0]['content']['parts'][0]['text'] ?? ($gemRes['text'] ?? '');
$rawText = trim((string)$rawText);
if ($rawText === '') jexit(502, ['ok' => false, 'error' => 'Geminiが空の応答を返しました']);

$parsed = json_decode($rawText, true);
if (!is_array($parsed)) {
  error_log('Gemini invalid JSON: ' . mb_substr($rawText, 0, 500));
  jexit(502, ['ok' => false, 'error' => 'Gemini応答のJSON解析に失敗しました']);
}
$candidates = array_slice($parsed['candidates'] ?? [], 0, 3);
if (!$candidates) jexit(404, ['ok' => false, 'error' => '表紙から書誌候補を抽出できませんでした']);

/* ===== openBD（ISBN→メタ） ===== */
function openbd_by_isbn(string $isbn): array {
  $u = 'https://api.openbd.jp/v1/get?isbn=' . rawurlencode($isbn);
  $ch = curl_init($u);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_USERAGENT      => CURL_UA,
  ]);
  $res  = curl_exec($ch);
  $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($res === false || $http !== 200) return ['ok' => false];
  $j = json_decode($res, true);
  if (!is_array($j) || empty($j[0])) return ['ok' => false];
  $summary = $j[0]['summary'] ?? [];
  $authors = [];
  if (!empty($summary['author'])) {
    $authors = array_map('trim', preg_split('/[、,\/]/u', (string)$summary['author']));
    $authors = array_values(array_filter($authors, fn($x) => $x !== ''));
  }
  return [
    'ok'            => true,
    'title'         => $summary['title'] ?? '',
    'authors'       => $authors,
    'publisher'     => $summary['publisher'] ?? '',
    'publishedDate' => $summary['pubdate'] ?? '',
    'cover'         => $summary['cover'] ?? '',
    'source'        => 'openbd',
  ];
}

/* ===== Google Books（クエリ→候補） ===== */
function gb_search(string $q, string $apiKey, int $max = 5): array {
  $u = 'https://www.googleapis.com/books/v1/volumes?q=' . rawurlencode($q)
     . '&maxResults=' . intval($max)
     . '&printType=books'
     . '&key=' . rawurlencode($apiKey);
  $ch = curl_init($u);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 20,
    CURLOPT_USERAGENT      => CURL_UA,
  ]);
  $res  = curl_exec($ch);
  $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($res === false || $http !== 200) return [];
  $j = json_decode($res, true);
  if (empty($j['items'])) return [];
  $out = [];
  foreach ($j['items'] as $it) {
    $vi = $it['volumeInfo'] ?? [];
    $isbn13 = null;
    foreach (($vi['industryIdentifiers'] ?? []) as $id) {
      if (($id['type'] ?? '') === 'ISBN_13' && isset($id['identifier'])) {
        $isbn13 = only_digits((string)$id['identifier']);
        break;
      }
    }
    $out[] = [
      'title'         => (string)($vi['title'] ?? ''),
      'authors'       => array_values(array_map('strval', (array)($vi['authors'] ?? []))),
      'publisher'     => (string)($vi['publisher'] ?? ''),
      'publishedDate' => (string)($vi['publishedDate'] ?? ''),
      'description'   => (string)($vi['description'] ?? ''),
      'infoLink'      => (string)($vi['infoLink'] ?? ''),
      'isbn13'        => $isbn13,
      'source'        => 'googlebooks',
    ];
  }
  return $out;
}
function score_match(array $cand, array $book): int {
  $score = 0;
  $ct = trim((string)($cand['title'] ?? ''));
  $bt = trim((string)($book['title'] ?? ''));
  $cauth = array_map('trim', (array)($cand['authors'] ?? []));
  $bauth = array_map('trim', (array)($book['authors'] ?? []));
  $cpub = trim((string)($cand['publisher'] ?? ''));
  $bpub = trim((string)($book['publisher'] ?? ''));

  if ($ct && $bt && (mb_strpos($bt, $ct) !== false || mb_strpos($ct, $bt) !== false)) $score += 3;
  if ($cauth) {
    $joined = implode(', ', $bauth);
    foreach ($cauth as $a) { if ($a && (mb_strpos($joined, $a) !== false || mb_strpos($bt, $a) !== false)) { $score += 2; break; } }
    foreach ($cauth as $a) { if (in_array($a, $bauth, true)) { $score += 2; break; } }
  }
  if ($cpub && $bpub && ($cpub === $bpub || mb_strpos($bpub, $cpub) !== false || mb_strpos($cpub, $bpub) !== false)) $score += 1;
  return $score;
}

/* ===== まず候補テキストからISBNが拾えれば openBD 直行 ===== */
foreach ($candidates as $c) {
  $maybeIsbn = extract_isbn13_from_texts(
    (string)($c['title'] ?? ''),
    implode(' ', (array)($c['authors'] ?? [])),
    (string)($c['publisher'] ?? '')
  );
  if ($maybeIsbn && is_valid_isbn13($maybeIsbn)) {
    $obd = openbd_by_isbn($maybeIsbn);
    if (!empty($obd['ok'])) {
      jexit(200, [
        'ok'             => true,
        'isbn13'         => $maybeIsbn,
        'title'          => $obd['title'] ?: (string)($c['title'] ?? ''),
        'authors'        => array_values((array)($obd['authors'] ?: ($c['authors'] ?? []))),
        'publisher'      => $obd['publisher'] ?: (string)($c['publisher'] ?? ''),
        'publishedDate'  => (string)($obd['publishedDate'] ?? ''),
        'infoLink'       => '',
        'cover'          => (string)($obd['cover'] ?? ''),
        'score'          => 999,
        'used_isbn_hint' => $maybeIsbn,
        'raw_candidates' => $candidates,
        'source'         => 'openbd',
      ]);
    }
  }
}

/* ===== ISBNが拾えない→Google Booksで段階検索 ===== */
$retrieved = []; // [{candidate, books[], used_isbn}]
foreach ($candidates as $c) {
  $title     = trim((string)($c['title'] ?? ''));
  $authors   = (array)($c['authors'] ?? []);
  $publisher = trim((string)($c['publisher'] ?? ''));
  if ($title === '') continue;

  $isbnFromText = extract_isbn13_from_texts($title, implode(' ', $authors), $publisher);
  $queries = [];
  if ($isbnFromText) $queries[] = 'isbn:' . $isbnFromText;
  if ($authors)      $queries[] = $title . ' ' . $authors[0];
  if ($publisher)    $queries[] = $title . ' ' . $publisher;
  $queries[] = $title;

  $booksAgg = [];
  foreach ($queries as $q) {
    $books = gb_search($q, $GOOGLE_BOOKS_API_KEY, str_starts_with($q, 'isbn:') ? 5 : 3);
    foreach ($books as $b) $booksAgg[] = $b;
    if (str_starts_with($q, 'isbn:') && $books) break;
  }
  $seen = []; $uniq = [];
  foreach ($booksAgg as $b) {
    $k = $b['isbn13'] ?: $b['infoLink'];
    if (!$k || isset($seen[$k])) continue;
    $seen[$k] = true;
    $uniq[] = $b;
  }
  if ($uniq) $retrieved[] = ['candidate' => $c, 'books' => $uniq, 'used_isbn' => $isbnFromText];
}
if (!$retrieved) {
  jexit(404, ['ok' => false, 'error' => 'Google Booksで照合できませんでした', 'candidates' => $candidates]);
}

/* ベストマッチ選定 */
$best = null; $bestScore = -1;
foreach ($retrieved as $item) {
  $cand = $item['candidate'];
  foreach ($item['books'] as $b) {
    $s = score_match($cand, $b);
    if ($s > $bestScore) {
      $bestScore = $s;
      $best = ['candidate' => $cand, 'book' => $b, 'score' => $s, 'used_isbn' => $item['used_isbn']];
    }
  }
}
if (!$best) jexit(404, ['ok' => false, 'error' => '一致が弱くISBNを確定できませんでした']);

$book   = $best['book'];
$isbn13 = $book['isbn13'];
if (!$isbn13 || !is_valid_isbn13($isbn13)) {
  jexit(404, ['ok' => false, 'error' => 'ISBN-13の確定に失敗しました', 'best' => $best]);
}

/* 最後に openBD で強化 */
$obd = openbd_by_isbn($isbn13);
if (!empty($obd['ok'])) {
  jexit(200, [
    'ok'             => true,
    'isbn13'         => $isbn13,
    'title'          => $obd['title'] ?: (string)($book['title'] ?? ''),
    'authors'        => array_values((array)($obd['authors'] ?: ($book['authors'] ?? []))),
    'publisher'      => $obd['publisher'] ?: (string)($book['publisher'] ?? ''),
    'publishedDate'  => (string)($obd['publishedDate'] ?: ($book['publishedDate'] ?? '')),
    'infoLink'       => (string)($book['infoLink'] ?? ''),
    'cover'          => (string)($obd['cover'] ?? ''),
    'score'          => $best['score'],
    'used_isbn_hint' => $best['used_isbn'],
    'raw_candidates' => $candidates,
    'source'         => 'openbd+googlebooks',
  ]);
}

/* openBD 無し → Google Books の結果を返す */
jexit(200, [
  'ok'             => true,
  'isbn13'         => $isbn13,
  'title'          => (string)($book['title'] ?? ''),
  'authors'        => array_values(array_map('strval', (array)($book['authors'] ?? []))),
  'publisher'      => (string)($book['publisher'] ?? ''),
  'publishedDate'  => (string)($book['publishedDate'] ?? ''),
  'infoLink'       => (string)($book['infoLink'] ?? ''),
  'cover'          => '',
  'score'          => $best['score'],
  'used_isbn_hint' => $best['used_isbn'],
  'raw_candidates' => $candidates,
  'source'         => 'googlebooks',
]);
