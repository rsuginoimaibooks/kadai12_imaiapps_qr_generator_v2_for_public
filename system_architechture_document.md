# 技術仕様書  
## 今井書店アプリ 商品ページダイレクトQRジェネレーター

---

## 1. 概要

本アプリケーションは、今井書店内で利用する「今井書店アプリ」商品ページへの **ダイレクトQRコード生成ツール** です。  

- ユーザー認証を行い、書籍ISBNを基にURLを生成  
- 外部QRコードAPIで画像を取得  
- 登録済みQRコードの管理（作成・一覧・編集・削除）が可能  
- 書籍表紙画像をアップロードすると、**Gemini + openBD + Google Books API** を利用して ISBN を推定 → 保存までワンストップ処理

---

## 2. ファイル構成と役割

### 共通・インフラ
- **funcs.php**  
  共通関数：XSS対策、CSRF対策、DB接続、SQLエラー処理、リダイレクト、ログイン認証。

### 認証・ユーザー管理
- **login.php** : ログイン画面  
- **login_act.php** : ログイン処理、セッション確立  
- **logout.php** : セッション破棄、ログアウト  
- **register.php** : 新規登録画面  
- **register_act.php** : 新規登録処理（ハッシュ化保存）  
- **register_complete.php** : 登録完了画面  
- **register_list.php** : 登録ユーザー一覧  

### QRコード関連
- **index.php** : ホーム画面、機能メニュー  
- **create.php** : 新規作成ページ（手入力 + 画像ISBN推定）  
- **isbn_from_image.php** : ISBN推定API（Gemini → openBD → Google Books → openBD強化）  
- **save.php** : 新規保存処理（ISBNからURL生成 → DB保存 → JSON返却）  
- **view.php** : QRコード一覧（外部QR APIで即時生成）  
- **update_view.php** : 編集フォーム表示  
- **update.php** : 更新処理  
- **delete.php** : 削除処理（CSRF必須）  

### 補助
- **hash.php** : パスワードハッシュ化テスト  
- **user_table.sql** : ユーザーテーブル定義  
- **qrlist_table.sql** : QRコードテーブル定義  

---

## 3. データベース構造

### user_table

| カラム         | 型                | 説明              |
|----------------|-------------------|-------------------|
| id             | BIGINT PK AI      | ユーザーID        |
| user_name      | VARCHAR(100)      | 表示名            |
| lid            | VARCHAR(64)       | ログインID（UNQ） |
| lpw            | VARCHAR(255)      | パスワード（ハッシュ） |
| role           | ENUM(user/admin)  | 権限              |
| status         | ENUM(active/locked/deleted) | アカウント状態 |
| created_at     | TIMESTAMP         | 登録日時          |
| updated_at     | TIMESTAMP         | 更新日時          |
| last_login_at  | TIMESTAMP NULL    | 最終ログイン日時  |
| failed_count   | INT UNSIGNED      | ログイン失敗回数  |

### qrlist_table

| カラム       | 型                   | 説明                       |
|--------------|----------------------|----------------------------|
| id           | BIGINT PK AI         | レコードID                 |
| owner_id     | BIGINT FK            | 登録ユーザーID（user_table.id） |
| store        | VARCHAR(100)         | 店舗名                     |
| isbn         | CHAR(13)             | ISBN（13桁）               |
| memo         | TEXT                 | メモ                       |
| url          | VARCHAR(255) GENERATED | 商品URL（生成列）        |
| created_at   | TIMESTAMP            | 登録日時                   |
| updated_at   | TIMESTAMP            | 更新日時                   |

---

## 4. ER図

```mermaid
erDiagram
    USER_TABLE ||--o{ QRLIST_TABLE : "owns (owner_id)"
    
    USER_TABLE {
        BIGINT id PK "ユーザーID"
        VARCHAR user_name "表示名"
        VARCHAR lid "ログインID （UNIQUE）"
        VARCHAR lpw "パスワードハッシュ"
        ENUM role "user/admin"
        ENUM status "active/locked/deleted"
        TIMESTAMP created_at "作成日時"
        TIMESTAMP updated_at "更新日時"
        TIMESTAMP last_login_at "最終ログイン"
        INT failed_count "連続失敗回数"
    }

    QRLIST_TABLE {
        BIGINT id PK "QRレコードID"
        BIGINT owner_id FK "登録ユーザーID -> USER_TABLE.id"
        VARCHAR store "店舗名"
        CHAR isbn "ISBN-13"
        TEXT memo "メモ（書名など）"
        VARCHAR url "商品ページ直リンク（生成列）"
        TIMESTAMP created_at "作成日時"
        TIMESTAMP updated_at "更新日時"
    }
```

---

## 5. 主な処理フロー

### 認証
1. login.php → login_act.php  
2. DB検索・パスワード検証 → セッション発行  
3. 認証必須ページでは funcs.php の **sschk()** を通過必須  

### QRコード作成
- **手入力フロー**  
  create.php → save.php → DB保存 → view.phpで確認  

- **画像推定フロー**  
  create.php → isbn_from_image.php（Gemini + openBD + Google Books）  
  → ISBN確定 → save.php → DB保存  

### 管理機能
- view.php : 一覧表示 + QR即時生成 + DLリンク  
- update_view.php / update.php : 編集機能  
- delete.php : 削除機能（CSRF必須）  

---

## 6. シーケンス図

### 6.1 認証フロー（ログイン）

```mermaid
sequenceDiagram
    autonumber
    participant U as User (Browser)
    participant L as login.php
    participant A as login_act.php
    participant DB as MySQL (user_table)

    U->>L: GET /login.php
    U->>L: 入力（lid, lpw, csrf）
    U->>A: POST /login_act.php (lid, lpw, csrf)
    A->>A: CSRF検証 / 入力検証
    A->>DB: SELECT id, user_name, lpw WHERE lid=:lid
    DB-->>A: ユーザ情報
    A->>A: password_verify()
    A->>U: セッション発行 (session_regenerate_id) → redirect index.php
```

---

### 6.2 QR 作成（手入力）

```mermaid
sequenceDiagram
    autonumber
    participant U as User (Browser)
    participant C as create.php
    participant S as save.php
    participant DB as MySQL (qrlist_table)
    participant Q as QRServer API

    U->>C: GET /create.php
    U->>C: 店舗名・ISBN・メモ入力（csrf含む）
    U->>S: POST /save.php (store, isbn, memo, csrf)
    S->>S: CSRF検証 / ISBN正規化(13桁)
    S->>DB: INSERT qrlist_table
    DB-->>S: 新規ID
    S->>Q: GET /create-qr-code?data={url}
    Q-->>S: PNG画像URL
    S-->>U: JSON { ok, id, url, qr_image }
```

---

### 6.3 画像から ISBN 推定 → 保存

```mermaid
sequenceDiagram
    autonumber
    participant U as User (Browser)
    participant I as isbn_from_image.php
    participant G as Gemini API
    participant O as openBD API
    participant B as Google Books API
    participant S as save.php
    participant DB as MySQL (qrlist_table)
    participant Q as QRServer API

    U->>I: POST /isbn_from_image.php (image, csrf)
    I->>G: generateContent (cover JSON extraction)
    G-->>I: 候補(title/authors/publisher)
    I->>O: ISBN検索 (openBD)
    O-->>I: 書誌情報（成功時）
    I->>B: 書誌検索 (Google Books)
    B-->>I: 候補（含 ISBN）
    I-->>U: JSON { isbn13, title, authors, source }
    U->>S: POST /save.php (store, isbn, memo, csrf)
    S->>DB: INSERT
    DB-->>S: 新規ID
    S->>Q: QR画像生成
    Q-->>S: PNG画像URL
    S-->>U: JSON { ok, id, url, qr_image }
```

---

### 6.4 更新・削除フロー

```mermaid
sequenceDiagram
    participant U as User (Browser)
    participant V as view.php
    participant UV as update_view.php
    participant UP as update.php
    participant D as delete.php
    participant DB as MySQL

    U->>V: GET /view.php
    U->>UV: GET /update_view.php?id=...
    U->>UP: POST /update.php (id, store, isbn, memo, csrf)
    UP->>DB: UPDATE qrlist_table
    DB-->>UP: OK → redirect /view.php

    U->>D: POST /delete.php (id, csrf)
    D->>DB: DELETE FROM qrlist_table
    DB-->>D: OK → redirect /view.php
```

---

## 7. 外部サービス利用

- **Gemini API** : 表紙画像からタイトル/著者/出版社候補を抽出  
- **openBD** : 日本語書誌情報・カバー画像取得  
- **Google Books API** : ISBN確定や補完用  
- **外部QR生成API (api.qrserver.com)** : QRコード画像生成  

---

## 8. セキュリティ対策

- ログイン必須ページは `sschk()`  
- 更新系操作は **POST + CSRF token**  
- DBは **プリペアドステートメント** のみ  
- 出力は `h()` でHTMLエスケープ  
- アップロード画像は **MIME検査 + 再エンコード**  

---

## 9. 注意点・今後の拡張

- APIキー（Gemini, Google Books）は本番環境では環境変数化が望ましい  
- QR生成APIの代替手段を検討可能  
- ISBN未検出時の入力補助UIを強化予定  
- 書誌メタ情報をDB保存し、社内活用を検討  
